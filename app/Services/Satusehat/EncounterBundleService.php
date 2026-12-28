<?php

namespace App\Services\Satusehat;

use App\Models\Registration;
use App\Services\Satusehat\Resources\CompositionResource;
use App\Services\Satusehat\Resources\ConditionResource;
use App\Services\Satusehat\Resources\MedicationRequestResource;
use App\Services\Satusehat\Resources\ObservationResource;
use Illuminate\Support\Str;
use RuntimeException;

class EncounterBundleService
{
    public function __construct(
        private ConditionResource $condition,
        private ObservationResource $observation,
        private MedicationRequestResource $medicationRequest,
        private CompositionResource $composition,
    ) {
    }

    public function make(Registration $registration): array
    {
        $registration->loadMissing([
            'medicalRecord.icd10Codes',
            'medicalRecord.prescription.items.medication',
            'patient',
            'doctor.user',
        ]);

        $medicalRecord = $registration->medicalRecord;

        if (! $medicalRecord) {
            throw new RuntimeException(
                'Medical Record belum tersedia untuk sinkronisasi.'
            );
        }

        if (! $registration->satusehat_encounter_id) {
            throw new RuntimeException(
                'Encounter SATUSEHAT belum tersedia.'
            );
        }

        $entries = [];

        $references = [
            'conditions' => [],
            'observation' => null,
            'medication_requests' => [],
        ];

        $conditions = $this->condition->make($medicalRecord);

        foreach ($conditions as $condition) {
            $reference = 'urn:uuid:' . Str::uuid();

            $entries[] = $this->transactionEntry(
                $reference,
                $condition
            );

            $references['conditions'][] = $reference;
        }

        $observation = $this->observation->make($medicalRecord);

        if ($observation !== null) {
            $reference = 'urn:uuid:' . Str::uuid();

            $entries[] = $this->transactionEntry(
                $reference,
                $observation
            );

            $references['observation'] = $reference;
        }

        $medicalRecord->loadMissing('prescription.items.medication');

        if ($medicalRecord->prescription) {
            foreach ($medicalRecord->prescription->items as $item) {
                $medicationRequest = $this->medicationRequest->make(
                    $item,
                    $registration
                );

                $reference = 'urn:uuid:' . Str::uuid();

                $entries[] = $this->transactionEntry(
                    $reference,
                    $medicationRequest
                );

                $references['medication_requests'][] = $reference;
            }
        }

        $composition = $this->composition->make(
            $medicalRecord,
            $references
        );

        $entries[] = $this->transactionEntry(
            'urn:uuid:' . Str::uuid(),
            $composition
        );

        return [
            'resourceType' => 'Bundle',
            'type' => 'transaction',
            'entry' => $entries,
        ];
    }

    private function transactionEntry(
        string $fullUrl,
        array $resource
    ): array {
        return [
            'fullUrl' => $fullUrl,
            'resource' => $resource,
            'request' => [
                'method' => 'POST',
                'url' => $resource['resourceType'],
            ],
        ];
    }
}
