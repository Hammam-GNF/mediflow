<?php

namespace Database\Seeders;

use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\Icd10Code;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Registration;
use App\Models\User;
use App\Services\Billing\CashierShiftService;
use App\Services\Billing\PaymentService;
use App\Services\Doctor\ExaminationService;
use App\Services\Queue\QueueWorkflowService;
use App\Services\Registration\RegistrationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoClinicSeeder extends Seeder
{
    private const CASHIER_EMAIL = 'demo.cashier@mediflow.test';

    private const SHIFT_MARKER = '[DEMO-MEDIFLOW-SHIFT]';

    public function run(
        RegistrationService $registrationService,
        QueueWorkflowService $queueWorkflowService,
        ExaminationService $examinationService,
        CashierShiftService $cashierShiftService,
        PaymentService $paymentService,
    ): void {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'DemoClinicSeeder hanya boleh dijalankan di environment local.'
            );
        }

        $admin = User::role('admin')->orderBy('id')->first();

        if (! $admin) {
            throw new RuntimeException('Admin tidak ditemukan.');
        }

        $doctors = Doctor::query()
            ->where('is_active', true)
            ->whereHas('user')
            ->whereHas('polyclinic', fn ($query) => $query->where('is_active', true))
            ->with('user')
            ->orderBy('id')
            ->get();

        $patients = Patient::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->limit(8)
            ->get();

        $medications = Medication::query()
            ->where('is_active', true)
            ->whereHas('stock', fn ($query) => $query->where('current_stock', '>=', 1))
            ->with('stock')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $icd10 = Icd10Code::query()
            ->where('is_active', true)
            ->where('code', 'R50.9')
            ->first()
            ?? Icd10Code::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->first();

        if ($doctors->isEmpty()) {
            throw new RuntimeException('Dokter aktif tidak ditemukan.');
        }

        if ($patients->count() < 8) {
            throw new RuntimeException('Minimal 8 pasien aktif dibutuhkan.');
        }

        if ($medications->count() < 3) {
            throw new RuntimeException('Minimal 3 obat aktif dengan stok tersedia dibutuhkan.');
        }

        if (! $icd10) {
            throw new RuntimeException('Kode ICD-10 aktif tidak ditemukan.');
        }

        $cashier = User::query()
            ->where('email', self::CASHIER_EMAIL)
            ->first();

        if ($cashier && ! $cashier->hasRole('cashier')) {
            throw new RuntimeException(
                'Email demo cashier sudah digunakan akun dengan role berbeda.'
            );
        }

        if (! $cashier) {
            $cashier = User::create([
                'name' => 'Demo Cashier',
                'email' => self::CASHIER_EMAIL,
                'password' => Hash::make('password'),
            ]);

            $cashier->assignRole('cashier');
        }

        $this->ensureDemoShift($cashier, $cashierShiftService);

        $scenarios = [
            ['status' => 'waiting'],
            ['status' => 'waiting'],
            ['status' => 'called'],
            ['status' => 'cancelled'],
            ['status' => 'in_progress'],
            ['status' => 'completed', 'payment' => null],
            ['status' => 'completed', 'payment' => 'cash'],
            ['status' => 'completed', 'payment' => 'transfer'],
        ];

        $created = 0;
        $skipped = 0;
        $examIndex = 0;

        foreach ($scenarios as $index => $scenario) {
            $marker = sprintf('[DEMO-CLINIC-%02d]', $index + 1);

            $exists = Registration::withTrashed()
                ->where('complaint', 'like', $marker . '%')
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            DB::transaction(function () use (
                $index,
                $scenario,
                $marker,
                $admin,
                $doctors,
                $patients,
                $medications,
                $icd10,
                $registrationService,
                $queueWorkflowService,
                $examinationService,
                $cashier,
                $paymentService,
                &$examIndex,
            ) {
                $doctor = $doctors[$index % $doctors->count()];
                $patient = $patients[$index];

                $registration = $registrationService->create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'complaint' => $marker . ' Kunjungan demonstrasi MediFlow.',
                ], $admin);

                $queue = $registration->queue;

                if (in_array($scenario['status'], [
                    'called',
                    'cancelled',
                    'in_progress',
                    'completed',
                ], true)) {
                    $queueWorkflowService->call($queue, $admin);
                    $queue->refresh();
                }

                if ($scenario['status'] === 'cancelled') {
                    $queueWorkflowService->cancel($queue, $admin);

                    return;
                }

                if (in_array($scenario['status'], [
                    'in_progress',
                    'completed',
                ], true)) {
                    $queueWorkflowService->start($queue, $doctor->user);
                    $queue->refresh();
                }

                if ($scenario['status'] !== 'completed') {
                    return;
                }

                $medication = $medications[$examIndex];

                $examinationService->store($queue, $doctor->user, [
                    'chief_complaint' => 'Keluhan pasien untuk demonstrasi pemeriksaan.',
                    'diagnosis' => 'Fever, unspecified',
                    'examination_notes' => 'Pemeriksaan fisik dilakukan. Kondisi pasien stabil.',
                    'primary_icd10_id' => $icd10->id,
                    'medications' => [
                        [
                            'medication_id' => $medication->id,
                            'quantity' => 1,
                            'dosage' => '1 unit',
                            'frequency' => '3 kali sehari',
                            'duration' => '3 hari',
                            'notes' => 'Data resep demonstrasi.',
                        ],
                    ],
                ]);

                $examIndex++;

                if (empty($scenario['payment'])) {
                    return;
                }

                $invoice = $registration->invoice()->firstOrFail();

                $paymentData = [
                    'payment_method' => $scenario['payment'],
                    'amount' => number_format(
                        (float) $invoice->total_amount,
                        2,
                        '.',
                        ''
                    ),
                    'notes' => 'Pembayaran demonstrasi MediFlow.',
                ];

                if ($scenario['payment'] === 'transfer') {
                    $paymentData['payment_reference'] = 'DEMO-TRF-CLINIC-01';
                }

                $paymentService->create(
                    $invoice,
                    $cashier,
                    $paymentData,
                );
            });

            $created++;
        }

        $this->command?->info(
            "Demo Clinic selesai. Dibuat: {$created}, dilewati: {$skipped}."
        );

        $this->command?->table(
            ['Status', 'Total'],
            collect($scenarios)
                ->countBy('status')
                ->map(fn ($total, $status) => [$status, $total])
                ->values()
                ->all()
        );
    }

    private function ensureDemoShift(
        User $cashier,
        CashierShiftService $shiftService,
    ): CashierShift {
        $openShift = CashierShift::query()
            ->where('user_id', $cashier->id)
            ->where('status', 'open')
            ->first();

        if ($openShift) {
            if (! str_starts_with(
                (string) $openShift->notes,
                self::SHIFT_MARKER
            )) {
                throw new RuntimeException(
                    'Demo cashier memiliki shift aktif non-demo. Seeder dihentikan agar shift tersebut tidak digunakan.'
                );
            }

            return $openShift;
        }

        $shift = $shiftService->open($cashier, [
            'opening_balance' => 100000,
            'notes' => self::SHIFT_MARKER . ' Shift kasir demonstrasi.',
        ]);

        if (! $shift) {
            throw new RuntimeException(
                'Gagal membuka shift kasir demonstrasi.'
            );
        }

        return $shift;
    }
}
