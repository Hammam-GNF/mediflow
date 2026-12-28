<?php

namespace App\Services\Satusehat;

use App\Models\Registration;
use App\Models\SatusehatSyncLog;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SatusehatEncounterService
{
    public function __construct(
        private SatusehatService $satusehat
    ) {
    }

    public function sync(Registration $registration): void
    {
        $registration->load([
            'patient',
            'doctor',
            'polyclinic',
            'queue',
            'medicalRecord',
        ]);

        if (filled($registration->satusehat_encounter_id)) {
            return;
        }

        $payload = null;

        try {
            $organizationId = setting('satusehat_organization_id');

            $patientId = $registration->patient?->satusehat_patient_id;
            $practitionerId = $registration->doctor?->satusehat_practitioner_id;
            $locationId = $registration->polyclinic?->satusehat_location_id;

            $queue = $registration->queue;
            $medicalRecord = $registration->medicalRecord;

            $requirements = [
                'SATUSEHAT Patient ID' => $patientId,
                'SATUSEHAT Practitioner ID' => $practitionerId,
                'SATUSEHAT Organization ID' => $organizationId,
                'SATUSEHAT Location ID' => $locationId,
            ];

            foreach ($requirements as $label => $value) {
                if (blank($value)) {
                    throw new RuntimeException(
                        "{$label} is not configured."
                    );
                }
            }

            if (
                $queue === null
                || $queue->status !== 'done'
                || $queue->started_at === null
            ) {
                throw new RuntimeException(
                    'Completed queue with a start time is required for Encounter synchronization.'
                );
            }

            if (
                $medicalRecord === null
                || $medicalRecord->examined_at === null
            ) {
                throw new RuntimeException(
                    'Completed medical record is required for Encounter synchronization.'
                );
            }

            if ($registration->registration_date === null) {
                throw new RuntimeException(
                    'Registration date is required for Encounter synchronization.'
                );
            }

            $registrationDate = $registration->registration_date;
            $startedAt = $queue->started_at;
            $examinedAt = $medicalRecord->examined_at;

            if (
                $startedAt->lt($registrationDate)
                || $examinedAt->lt($startedAt)
            ) {
                throw new RuntimeException(
                    'Encounter timestamps are inconsistent.'
                );
            }

            $identifierSystem = 'http://sys-ids.kemkes.go.id/encounter/'
                . $organizationId;

            $identifierValue = $registration->registration_number;

            /*
             * Recovery:
             * Search existing Encounter before creating a new one.
             */
            $existingEncounterId = $this->findExistingEncounter(
                patientId: $patientId,
                identifierSystem: $identifierSystem,
                identifierValue: $identifierValue,
            );

            if ($existingEncounterId !== null) {
                $this->storeEncounterId(
                    registration: $registration,
                    encounterId: $existingEncounterId,
                    action: 'recovered'
                );

                return;
            }

            $payload = [
                'resourceType' => 'Encounter',

                'identifier' => [[
                    'system' => $identifierSystem,
                    'value' => $identifierValue,
                ]],

                'status' => 'finished',

                'statusHistory' => [
                    [
                        'status' => 'arrived',
                        'period' => [
                            'start' => $registrationDate
                                ->copy()
                                ->utc()
                                ->toIso8601String(),
                            'end' => $startedAt
                                ->copy()
                                ->utc()
                                ->toIso8601String(),
                        ],
                    ],
                    [
                        'status' => 'in-progress',
                        'period' => [
                            'start' => $startedAt
                                ->copy()
                                ->utc()
                                ->toIso8601String(),
                            'end' => $examinedAt
                                ->copy()
                                ->utc()
                                ->toIso8601String(),
                        ],
                    ],
                    [
                        'status' => 'finished',
                        'period' => [
                            'start' => $examinedAt
                                ->copy()
                                ->utc()
                                ->toIso8601String(),
                        ],
                    ],
                ],

                'class' => [
                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                    'code' => 'AMB',
                    'display' => 'ambulatory',
                ],

                'subject' => [
                    'reference' => 'Patient/' . $patientId,
                ],

                'participant' => [[
                    'individual' => [
                        'reference' => 'Practitioner/' . $practitionerId,
                    ],
                ]],

                'period' => [
                    'start' => $registrationDate
                        ->copy()
                        ->utc()
                        ->toIso8601String(),
                    'end' => $examinedAt
                        ->copy()
                        ->utc()
                        ->toIso8601String(),
                ],

                'serviceProvider' => [
                    'reference' => 'Organization/' . $organizationId,
                ],

                'location' => [[
                    'location' => [
                        'reference' => 'Location/' . $locationId,
                    ],
                    'status' => 'completed',
                ]],
            ];

            $response = $this->satusehat->post(
                '/Encounter',
                $payload
            );

            if (! $response->successful()) {
                throw new RuntimeException(
                    'SATUSEHAT Encounter request failed. HTTP status: '
                    . $response->status()
                );
            }

            if ($response->json('resourceType') !== 'Encounter') {
                throw new RuntimeException(
                    'SATUSEHAT returned an invalid Encounter response.'
                );
            }

            $encounterId = $response->json('id');

            if (blank($encounterId)) {
                throw new RuntimeException(
                    'SATUSEHAT returned a successful response without an Encounter ID.'
                );
            }

            $this->storeEncounterId(
                registration: $registration,
                encounterId: $encounterId,
                action: 'created'
            );
        } catch (Throwable $exception) {
            $this->writeSyncLog(
                registration: $registration,
                status: 'failed',
                action: 'synchronization_failed',
                exception: $exception,
            );

            throw $exception;
        }
    }

    private function findExistingEncounter(
        string $patientId,
        string $identifierSystem,
        string $identifierValue,
    ): ?string {
        $response = $this->satusehat->get(
            '/Encounter',
            [
                'subject' => $patientId,
            ]
        );

        if (! $response->successful()) {
            throw new RuntimeException(
                'SATUSEHAT Encounter search failed. HTTP status: '
                . $response->status()
            );
        }

        $bundle = $response->json();

        if (
            ! is_array($bundle)
            || ($bundle['resourceType'] ?? null) !== 'Bundle'
            || ($bundle['type'] ?? null) !== 'searchset'
            || ! is_array($bundle['entry'] ?? null)
        ) {
            throw new RuntimeException(
                'SATUSEHAT returned an invalid Encounter search response.'
            );
        }

        $entries = $bundle['entry'];

        /*
         * Do not create a resource when search results are incomplete.
         */
        $hasNextPage = collect($bundle['link'] ?? [])
            ->contains(
                fn (array $link) => ($link['relation'] ?? null) === 'next'
            );

        $total = $bundle['total'] ?? null;

        if (
            $hasNextPage
            || (
                is_numeric($total)
                && (int) $total > count($entries)
            )
        ) {
            throw new RuntimeException(
                'SATUSEHAT Encounter search returned incomplete results.'
            );
        }

        $matches = collect($entries)
            ->map(fn (array $entry) => $entry['resource'] ?? null)
            ->filter(
                fn ($resource) =>
                    is_array($resource)
                    && ($resource['resourceType'] ?? null) === 'Encounter'
            )
            ->filter(function (array $resource) use (
                $identifierSystem,
                $identifierValue
            ) {
                return collect($resource['identifier'] ?? [])
                    ->contains(
                        fn (array $identifier) =>
                            ($identifier['system'] ?? null) === $identifierSystem
                            && ($identifier['value'] ?? null) === $identifierValue
                    );
            })
            ->values();

        if ($matches->count() > 1) {
            throw new RuntimeException(
                'Multiple SATUSEHAT Encounters match this registration identifier.'
            );
        }

        if ($matches->isEmpty()) {
            return null;
        }

        $encounterId = $matches->first()['id'] ?? null;

        if (blank($encounterId)) {
            throw new RuntimeException(
                'Matching SATUSEHAT Encounter does not contain a resource ID.'
            );
        }

        return $encounterId;
    }

    private function storeEncounterId(
        Registration $registration,
        string $encounterId,
        string $action,
    ): void {
        DB::transaction(function () use (
            $registration,
            $encounterId,
            $action
        ) {
            $lockedRegistration = Registration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            if (
                filled($lockedRegistration->satusehat_encounter_id)
                && $lockedRegistration->satusehat_encounter_id !== $encounterId
            ) {
                throw new RuntimeException(
                    'Registration already has a different SATUSEHAT Encounter ID.'
                );
            }

            $lockedRegistration->update([
                'satusehat_encounter_id' => $encounterId,
            ]);

            $this->writeSyncLog(
                registration: $registration,
                status: 'success',
                action: $action,
                resourceId: $encounterId,
            );
        });
    }

    private function writeSyncLog(
        Registration $registration,
        string $status,
        string $action,
        ?string $resourceId = null,
        ?Throwable $exception = null,
    ): void {
        try {
            SatusehatSyncLog::create([
                'resource_type' => 'Encounter',
                'resource_id' => $registration->id,
                'status' => $status,
                'payload' => json_encode([
                    'action' => $action,
                    'resource_type' => 'Encounter',
                ]),
                'response' => $resourceId,
                'error_message' => $exception === null
                    ? null
                    : 'Encounter synchronization failed: '
                        . $exception::class,
            ]);
        } catch (Throwable $loggingException) {
            report($loggingException);
        }
    }
}
