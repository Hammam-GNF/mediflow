<?php

namespace App\Services\Satusehat\Resources;

use App\Models\MedicalRecord;
use RuntimeException;

class ObservationResource
{
    public function make(MedicalRecord $medicalRecord): ?array
    {
        $medicalRecord->loadMissing([
            'registration.patient',
            'registration.doctor',
        ]);

        $registration = $medicalRecord->registration;

        if (! $registration?->patient?->satusehat_patient_id) {
            throw new RuntimeException(
                'ID Patient SATUSEHAT belum tersedia untuk Observation.'
            );
        }

        if (! $registration->satusehat_encounter_id) {
            throw new RuntimeException(
                'ID Encounter SATUSEHAT belum tersedia untuk Observation.'
            );
        }

        if (! $registration->doctor?->satusehat_practitioner_id) {
            throw new RuntimeException(
                'ID Practitioner SATUSEHAT belum tersedia untuk Observation.'
            );
        }

        if (! $medicalRecord->examined_at) {
            throw new RuntimeException(
                'Waktu pemeriksaan rekam medis belum tersedia untuk Observation.'
            );
        }

        $organizationId = setting('satusehat_organization_id');

        if (! filled($organizationId)) {
            throw new RuntimeException(
                'ID Organization SATUSEHAT belum dikonfigurasi untuk Observation.'
            );
        }

        $components = [];

        $quantities = [
            'height' => [
                'code' => '8302-2',
                'display' => 'Body height',
                'unit' => 'cm',
            ],
            'weight' => [
                'code' => '29463-7',
                'display' => 'Body weight',
                'unit' => 'kg',
            ],
            'body_temperature' => [
                'code' => '8310-5',
                'display' => 'Body temperature',
                'unit' => 'Cel',
            ],
            'heart_rate' => [
                'code' => '8867-4',
                'display' => 'Heart rate',
                'unit' => '/min',
            ],
            'respiratory_rate' => [
                'code' => '9279-1',
                'display' => 'Respiratory rate',
                'unit' => '/min',
            ],
        ];

        foreach ($quantities as $field => $definition) {
            $value = $medicalRecord->{$field};

            if ($value === null || $value === '') {
                continue;
            }

            $components[] = [
                'code' => [
                    'coding' => [
                        [
                            'system' => 'http://loinc.org',
                            'code' => $definition['code'],
                            'display' => $definition['display'],
                        ],
                    ],
                ],

                'valueQuantity' => [
                    'value' => (float) $value,
                    'unit' => $definition['unit'],
                    'system' => 'http://unitsofmeasure.org',
                    'code' => $definition['unit'],
                ],
            ];
        }

        if ($components === []) {
            return null;
        }

        return [
            'resourceType' => 'Observation',

            'identifier' => [
                [
                    'use' => 'official',
                    'system' => 'http://sys-ids.kemkes.go.id/observation/'.$organizationId,
                    'value' => (string) $medicalRecord->id,
                ],
            ],

            'status' => 'final',

            'category' => [
                [
                    'coding' => [
                        [
                            'system' =>
                                'http://terminology.hl7.org/CodeSystem/observation-category',
                            'code' => 'vital-signs',
                            'display' => 'Vital Signs',
                        ],
                    ],
                ],
            ],

            'code' => [
                'coding' => [
                    [
                        'system' => 'http://loinc.org',
                        'code' => '85353-1',
                        'display' => 'Vital signs panel',
                    ],
                ],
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

            'effectiveDateTime' => $medicalRecord
                ->examined_at
                ->copy()
                ->utc()
                ->toIso8601String(),

            'performer' => [
                [
                    'reference' =>
                        'Practitioner/' .
                        $registration->doctor->satusehat_practitioner_id,
                ],
            ],

            'component' => $components,
        ];
    }
}
