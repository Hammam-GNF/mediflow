<?php

namespace App\Services\Satusehat\Resources;

use App\Models\MedicalRecord;
use RuntimeException;

class ConditionResource
{
    public function make(MedicalRecord $medicalRecord): array
    {
        $medicalRecord->loadMissing([
            'registration.patient',
            'registration.doctor',
            'icd10Codes',
        ]);

        $registration = $medicalRecord->registration;

        if (! $registration?->patient?->satusehat_patient_id) {
            throw new RuntimeException(
                'ID Patient SATUSEHAT belum tersedia untuk Condition.'
            );
        }

        if (! $registration->satusehat_encounter_id) {
            throw new RuntimeException(
                'ID Encounter SATUSEHAT belum tersedia untuk Condition.'
            );
        }

        if (! $registration->doctor?->satusehat_practitioner_id) {
            throw new RuntimeException(
                'ID Practitioner SATUSEHAT belum tersedia untuk Condition.'
            );
        }

        if (! $medicalRecord->examined_at) {
            throw new RuntimeException(
                'Waktu pemeriksaan rekam medis belum tersedia untuk Condition.'
            );
        }

        if ($medicalRecord->icd10Codes->isEmpty()) {
            throw new RuntimeException(
                'Diagnosis ICD-10 belum tersedia untuk Condition.'
            );
        }

        $organizationId = setting('satusehat_organization_id');

        if (! filled($organizationId)) {
            throw new RuntimeException(
                'ID Organization SATUSEHAT belum dikonfigurasi untuk Condition.'
            );
        }

        $conditions = [];

        foreach ($medicalRecord->icd10Codes as $diagnosis) {
            if (! filled($diagnosis->code) || ! filled($diagnosis->name)) {
                throw new RuntimeException(
                    "Diagnosis ICD-10 {$diagnosis->id} belum memiliki kode atau nama."
                );
            }

            if (! $diagnosis->pivot?->id) {
                throw new RuntimeException(
                    "ID pivot diagnosis {$diagnosis->id} belum tersedia untuk Condition."
                );
            }

            $conditions[] = [
                'resourceType' => 'Condition',

                'identifier' => [
                    [
                        'use' => 'official',
                        'system' => 'http://sys-ids.kemkes.go.id/condition/'.$organizationId,
                        'value' => (string) $diagnosis->pivot->id,
                    ],
                ],

                'clinicalStatus' => [
                    'coding' => [
                        [
                            'system' =>
                                'http://terminology.hl7.org/CodeSystem/condition-clinical',
                            'code' => 'active',
                            'display' => 'Active',
                        ],
                    ],
                ],

                'verificationStatus' => [
                    'coding' => [
                        [
                            'system' =>
                                'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                            'code' => 'confirmed',
                            'display' => 'Confirmed',
                        ],
                    ],
                ],

                'category' => [
                    [
                        'coding' => [
                            [
                                'system' =>
                                    'http://terminology.hl7.org/CodeSystem/condition-category',
                                'code' => 'encounter-diagnosis',
                                'display' => 'Encounter Diagnosis',
                            ],
                        ],
                    ],
                ],

                'code' => [
                    'coding' => [
                        [
                            'system' => 'http://hl7.org/fhir/sid/icd-10',
                            'code' => $diagnosis->code,
                            'display' => $diagnosis->name,
                        ],
                    ],
                    'text' => $diagnosis->name,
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

                'recordedDate' => $medicalRecord
                    ->examined_at
                    ->copy()
                    ->utc()
                    ->toIso8601String(),

                'recorder' => [
                    'reference' =>
                        'Practitioner/' .
                        $registration->doctor->satusehat_practitioner_id,
                ],
            ];
        }

        return $conditions;
    }
}
