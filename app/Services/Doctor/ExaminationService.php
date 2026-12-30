<?php

namespace App\Services\Doctor;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Medication;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExaminationService
{
    public function store(
        Queue $queue,
        User $actor,
        array $data
    ): Registration {
        return DB::transaction(function () use ($queue, $actor, $data) {
            $lockedQueue = Queue::query()
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $registration = Registration::query()
                ->whereKey($lockedQueue->registration_id)
                ->lockForUpdate()
                ->firstOrFail();

            $doctor = $actor->doctor;

            if (
                $doctor === null
                || ! $doctor->is_active
                || $registration->doctor_id !== $doctor->id
            ) {
                abort(403);
            }

            if (
                $lockedQueue->status !== 'in_progress'
                || $registration->status !== 'registered'
            ) {
                throw ValidationException::withMessages([
                    'queue' => 'Pemeriksaan hanya dapat disimpan pada antrean yang sedang diperiksa.',
                ]);
            }

            if (
                MedicalRecord::query()
                    ->where('registration_id', $registration->id)
                    ->exists()
                || Invoice::withTrashed()
                    ->where('registration_id', $registration->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'queue' => 'Rekam medis atau invoice untuk kunjungan ini sudah pernah dibuat.',
                ]);
            }

            $recordData = $data;

            unset(
                $recordData['primary_icd10_id'],
                $recordData['secondary_icd10_ids'],
                $recordData['medications']
            );

            $medicalRecord = MedicalRecord::create([
                ...$recordData,
                'registration_id' => $registration->id,
                'examined_at' => now(),
            ]);

            $syncData = [];

            $primaryIcd10Id = $data['primary_icd10_id'] ?? null;

            if ($primaryIcd10Id) {
                $syncData[$primaryIcd10Id] = [
                    'diagnosis_type' => 'primary',
                ];
            }

            foreach ($data['secondary_icd10_ids'] ?? [] as $id) {
                if ($id == $primaryIcd10Id) {
                    continue;
                }

                $syncData[$id] = [
                    'diagnosis_type' => 'secondary',
                ];
            }

            $medicalRecord->icd10Codes()->sync($syncData);

            $prescription = Prescription::create([
                'medical_record_id' => $medicalRecord->id,
            ]);

            foreach ($data['medications'] ?? [] as $item) {
                $medication = Medication::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find($item['medication_id']);

                if ($medication === null) {
                    throw ValidationException::withMessages([
                        'medications' => [
                            'Medication is unavailable or inactive.',
                        ],
                    ]);
                }

                $stock = $medication->stock()
                    ->lockForUpdate()
                    ->first();

                if ($stock === null) {
                    throw ValidationException::withMessages([
                        'medications' => [
                            $medication->name . ' stock record is missing.',
                        ],
                    ]);
                }

                if ($stock->current_stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'medications' => [
                            $medication->name . ' stock is insufficient.',
                        ],
                    ]);
                }

                $prescription->items()->create([
                    'medication_id' => $item['medication_id'],
                    'quantity' => $item['quantity'],
                    'dosage' => $item['dosage'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'notes' => $item['notes'] ?? null,
                ]);

                $stock->decrement(
                    'current_stock',
                    $item['quantity']
                );

                $medication->stockMovements()->create([
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'notes' => 'Prescription #' . $prescription->id,
                    'user_id' => $actor->id,
                ]);
            }

            $invoice = Invoice::create([
                'invoice_number' => 'TMP-' . Str::uuid(),
                'invoice_date' => now(),
                'registration_id' => $registration->id,
                'total_amount' => 0,
                'subtotal_amount' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'status' => 'unpaid',
            ]);

            $invoiceNumber = 'INV-' . str_pad(
                (string) $invoice->id,
                6,
                '0',
                STR_PAD_LEFT
            );

            $invoice->update([
                'invoice_number' => $invoiceNumber,
            ]);

            $invoice->items()->create([
                'item_name' => 'Doctor Consultation',
                'quantity' => 1,
                'unit_price' => 50000,
                'subtotal' => 50000,
            ]);

            foreach (
                $prescription->items()
                    ->with('medication')
                    ->get() as $item
            ) {
                $invoice->items()->create([
                    'item_name' => $item->medication->name,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->medication->price,
                    'subtotal' => $item->quantity
                        * $item->medication->price,
                ]);
            }

            $subtotal = $invoice->items()->sum('subtotal');

            $invoice->update([
                'subtotal_amount' => $subtotal,
                'total_amount' => $subtotal,
            ]);

            $lockedQueue->update([
                'status' => 'done',
            ]);

            $registration->update([
                'status' => 'completed',
            ]);

            activity()
                ->causedBy($actor)
                ->performedOn($medicalRecord)
                ->event('examined')
                ->log('Medical record created');

            return $registration->fresh();
        }, 3);
    }
}
