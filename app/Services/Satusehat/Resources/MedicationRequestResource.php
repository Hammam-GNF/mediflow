<?php

namespace App\Services\Satusehat\Resources;

use App\Models\PrescriptionItem;
use App\Models\Registration;
use RuntimeException;

class MedicationRequestResource
{
    public function make(
        PrescriptionItem $item,
        Registration $registration
    ): array {
        $item->loadMissing([
            'medication',
            'prescription',
        ]);

        $registration->loadMissing([
            'doctor',
            'patient',
            'medicalRecord',
        ]);

        $medication = $item->medication;
        $prescription = $item->prescription;
        $medicalRecord = $registration->medicalRecord;
        $doctor = $registration->doctor;

        if (! $medication) {
            throw new RuntimeException(
                "Obat pada item resep {$item->id} tidak ditemukan."
            );
        }

        if (! $medication->kfa_code || ! $medication->kfa_display) {
            throw new RuntimeException(
                "Kode KFA obat {$medication->name} belum lengkap."
            );
        }

        if (! $prescription) {
            throw new RuntimeException(
                "Resep untuk item {$item->id} tidak ditemukan."
            );
        }

        if (! $medicalRecord?->examined_at) {
            throw new RuntimeException(
                'Waktu pemeriksaan rekam medis belum tersedia.'
            );
        }

        if (! $registration->satusehat_encounter_id) {
            throw new RuntimeException(
                'Encounter SATUSEHAT belum tersedia.'
            );
        }

        if (! $registration->patient?->satusehat_patient_id) {
            throw new RuntimeException(
                'ID Patient SATUSEHAT belum tersedia.'
            );
        }

        if (! $doctor?->satusehat_practitioner_id) {
            throw new RuntimeException(
                'ID Practitioner SATUSEHAT belum tersedia.'
            );
        }

        $organizationId = setting('satusehat_organization_id');

        if (! $organizationId) {
            throw new RuntimeException(
                'ID Organization SATUSEHAT belum dikonfigurasi.'
            );
        }

        $containedMedicationId = 'medication-' . $item->id;

        $dosage = collect([
            $item->dosage,
            $item->frequency,
            $item->duration,
        ])
            ->filter(fn ($value) => filled($value))
            ->implode(' | ');

        $resource = [
            'resourceType' => 'MedicationRequest',

            'identifier' => [
                [
                    'system' =>
                        'http://sys-ids.kemkes.go.id/prescription/' .
                        $organizationId,
                    'value' => (string) $prescription->id,
                ],
                [
                    'system' =>
                        'http://sys-ids.kemkes.go.id/prescription-item/' .
                        $organizationId,
                    'value' => (string) $item->id,
                ],
            ],

            'status' => 'active',

            'intent' => 'order',

            'medicationReference' => [
                'reference' => '#' . $containedMedicationId,
            ],

            'subject' => [
                'reference' =>
                    'Patient/' .
                    $registration->patient->satusehat_patient_id,
            ],

            'encounter' => [
                'reference' =>
                    'Encounter/' .
                    $registration->satusehat_encounter_id,
            ],

            'authoredOn' => $medicalRecord
                ->examined_at
                ->copy()
                ->utc()
                ->toIso8601String(),

            'requester' => [
                'reference' =>
                    'Practitioner/' .
                    $doctor->satusehat_practitioner_id,
            ],

            'contained' => [
                [
                    'resourceType' => 'Medication',
                    'id' => $containedMedicationId,

                    'code' => [
                        'coding' => [
                            [
                                'system' =>
                                    'http://sys-ids.kemkes.go.id/kfa',
                                'code' => $medication->kfa_code,
                                'display' => $medication->kfa_display,
                            ],
                        ],
                        'text' => $medication->kfa_display,
                    ],

                    'status' => 'active',
                ],
            ],

            'dosageInstruction' => [
                [
                    'text' => $dosage,
                ],
            ],

            'dispenseRequest' => [
                'quantity' => [
                    'value' => (float) $item->quantity,
                    'unit' => $medication->unit,
                ],
            ],
        ];

        if (filled($item->notes)) {
            $resource['note'] = [
                [
                    'text' => $item->notes,
                ],
            ];
        }

        return $resource;
    }
}
