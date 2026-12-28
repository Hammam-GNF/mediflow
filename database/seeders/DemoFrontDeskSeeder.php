<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Registration;
use App\Models\User;
use App\Services\Registration\RegistrationService;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoFrontDeskSeeder extends Seeder
{
    public function run(RegistrationService $registrationService): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'DemoFrontDeskSeeder hanya boleh dijalankan di environment local.'
            );
        }

        $admin = User::role('admin')
            ->orderBy('id')
            ->first();

        if (! $admin) {
            throw new RuntimeException(
                'Admin user tidak ditemukan. Seeder membutuhkan actor Admin.'
            );
        }

        $patients = Patient::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->limit(8)
            ->get();

        if ($patients->count() < 8) {
            throw new RuntimeException(
                'Minimal 8 pasien aktif dibutuhkan untuk data demo.'
            );
        }

        $doctors = Doctor::query()
            ->where('is_active', true)
            ->whereHas('user')
            ->whereHas('polyclinic', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('id')
            ->get();

        if ($doctors->isEmpty()) {
            throw new RuntimeException(
                'Tidak ada dokter aktif dengan poliklinik aktif.'
            );
        }

        $demoQueues = [
            'waiting',
            'waiting',
            'waiting',
            'waiting',
            'called',
            'called',
            'in_progress',
            'done',
        ];

        $created = 0;
        $skipped = 0;

        foreach ($demoQueues as $index => $queueStatus) {
            $marker = sprintf(
                '[DEMO-FRONT-DESK-%02d]',
                $index + 1
            );

            $existing = Registration::withTrashed()
                ->where('complaint', 'like', $marker . '%')
                ->exists();

            if ($existing) {
                $skipped++;
                continue;
            }

            $patient = $patients[$index];
            $doctor = $doctors[$index % $doctors->count()];

            $registration = $registrationService->create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'complaint' => $marker . ' Pengujian alur registrasi dan antrean.',
            ], $admin);

            $registration->queue()->update([
                'status' => $queueStatus,
            ]);

            if ($queueStatus === 'done') {
                $registration->update([
                    'status' => 'completed',
                ]);
            }

            $created++;
        }

        $this->command?->info(
            "Demo Front Desk selesai. Dibuat: {$created}, dilewati: {$skipped}."
        );

        $this->command?->table(
            ['Queue Status', 'Total'],
            collect($demoQueues)
                ->countBy()
                ->map(fn ($total, $status) => [$status, $total])
                ->values()
                ->all()
        );
    }
}
