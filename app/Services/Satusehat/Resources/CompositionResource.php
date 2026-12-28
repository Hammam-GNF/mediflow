<?php

namespace App\Services\Satusehat\Resources;

use App\Models\MedicalRecord;
use RuntimeException;

class CompositionResource
{
    public function make(
        MedicalRecord $medicalRecord,
        array $references
    ): array {
        $medicalRecord->loadMissing([
            'registration.patient',
            'registration.doctor.user',
        ]);

        $registration = $medicalRecord->registration;
        $patient = $registration->patient;
        $doctor = $registration->doctor;

        if (! $patient?->satusehat_patient_id) {
            throw new RuntimeException(
                'ID Patient SATUSEHAT belum tersedia untuk Composition.'
            );
        }

        if (! $doctor?->satusehat_practitioner_id) {
            throw new RuntimeException(
                'ID Practitioner SATUSEHAT belum tersedia untuk Composition.'
            );
        }

        if (! $registration->satusehat_encounter_id) {
            throw new RuntimeException(
                'ID Encounter SATUSEHAT belum tersedia untuk Composition.'
            );
        }

        if (! $medicalRecord->examined_at) {
            throw new RuntimeException(
                'Waktu pemeriksaan belum tersedia untuk Composition.'
            );
        }

        $organizationId = setting('satusehat_organization_id');

        if (! filled($organizationId)) {
            throw new RuntimeException(
                'ID Organization SATUSEHAT belum dikonfigurasi untuk Composition.'
            );
        }

        $sections = [];

        if ($references['conditions'] !== []) {
            $sections[] = [
                'title' => 'Condition',
                'entry' => array_map(
                    fn (string $reference) => [
                        'reference' => $reference,
                    ],
                    $references['conditions']
                ),
            ];
        }

        if ($references['observation'] !== null) {
            $sections[] = [
                'title' => 'Observation',
                'entry' => [
                    [
                        'reference' => $references['observation'],
                    ],
                ],
            ];
        }

        if ($references['medication_requests'] !== []) {
            $sections[] = [
                'title' => 'Medication Requests',
                'entry' => array_map(
                    fn (string $reference) => [
                        'reference' => $reference,
                    ],
                    $references['medication_requests']
                ),
            ];
        }

        return [
            'resourceType' => 'Composition',

            'identifier' => [
                [
                    'use' => 'official',
                    'system' => 'http://sys-ids.kemkes.go.id/composition/'.$organizationId,
                    'value' => (string) $medicalRecord->id,
                ],
            ],

            'status' => 'final',

            'type' => [
                'coding' => [
                    [
                        'system' => 'http://loinc.org',
                        'code' => '34133-9',
                        'display' => 'Summarization of Episode Note',
                    ],
                ],
            ],

            'subject' => [
                'reference' =>
                    'Patient/' . $patient->satusehat_patient_id,
            ],

            'encounter' => [
                'reference' =>
                    'Encounter/' . $registration->satusehat_encounter_id,
            ],

            'date' => $medicalRecord
                ->examined_at
                ->copy()
                ->utc()
                ->toIso8601String(),

            'author' => [
                [
                    'reference' =>
                        'Practitioner/' . $doctor->satusehat_practitioner_id,
                    'display' => $doctor->user->name,
                ],
            ],

            'title' => 'Medical Record Summary',

            'section' => $sections,
        ];
    }
}
