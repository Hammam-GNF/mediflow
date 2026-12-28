<?php

namespace App\Services\Satusehat;

use App\Models\Registration;
use App\Models\SatusehatSyncLog;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class SatusehatBundleService
{
    public function __construct(
        private SatusehatService $satusehat,
        private EncounterBundleService $bundleBuilder,
    ) {
    }

    public function sync(Registration $registration): array
    {
        $bundle = null;

        try {
            $bundle = $this->bundleBuilder->make($registration);

            $existingResources = $this->findExistingResources(
                $registration,
                $bundle
            );

            if ($existingResources !== null) {
                $this->storeResourceIds(
                    $registration,
                    $bundle,
                    $existingResources
                );

                $this->writeSyncLog(
                    registration: $registration,
                    status: 'success',
                    bundle: $bundle,
                    response: $existingResources,
                );

                return $existingResources;
            }

            $response = $this->satusehat->post('', $bundle);

            if (! $response->successful()) {
                throw new RuntimeException(
                    'SATUSEHAT Bundle request gagal. HTTP status: '.$response->status()
                );
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                throw new RuntimeException(
                    'Respons SATUSEHAT Bundle bukan JSON yang valid.'
                );
            }

            $this->validateTransactionResponse($bundle, $payload);

            $this->storeResourceIds($registration, $bundle, $payload);

            $this->writeSyncLog(
                registration: $registration,
                status: 'success',
                bundle: $bundle,
                response: $payload,
            );

            return $payload;
        } catch (Throwable $exception) {
            $this->writeSyncLog(
                registration: $registration,
                status: 'failed',
                bundle: $bundle,
                errorMessage: $exception::class,
            );

            throw $exception;
        }
    }

    private function findExistingResources(
        Registration $registration,
        array $bundle,
    ): ?array {
        $patientId = $registration->patient?->satusehat_patient_id;
        $encounterId = $registration->satusehat_encounter_id;

        if (
            ! is_string($patientId)
            || $patientId === ''
            || ! is_string($encounterId)
            || $encounterId === ''
        ) {
            throw new RuntimeException(
                'Patient atau Encounter SATUSEHAT belum memiliki ID.'
            );
        }

        $expectedResources = [];

        $identifierPrefixes = [
            'Condition' => 'http://sys-ids.kemkes.go.id/condition/',
            'Observation' => 'http://sys-ids.kemkes.go.id/observation/',
            'MedicationRequest' => 'http://sys-ids.kemkes.go.id/prescription-item/',
            'Composition' => 'http://sys-ids.kemkes.go.id/composition/',
        ];

        foreach ($bundle['entry'] ?? [] as $entry) {
            $resource = $entry['resource'] ?? null;

            if (! is_array($resource)) {
                throw new RuntimeException(
                    'Resource pada Bundle tidak valid.'
                );
            }

            $resourceType = $resource['resourceType'] ?? null;

            if (! is_string($resourceType) || $resourceType === '') {
                throw new RuntimeException(
                    'Resource type pada Bundle tidak valid.'
                );
            }

            $identifiers = $resource['identifier'] ?? [];

            if (! is_array($identifiers) || $identifiers === []) {
                throw new RuntimeException(
                    "Identifier resource {$resourceType} tidak tersedia."
                );
            }

            $identifierPrefix = $identifierPrefixes[$resourceType] ?? null;

            if ($identifierPrefix === null) {
                throw new RuntimeException(
                    "Resource type {$resourceType} tidak didukung untuk recovery."
                );
            }

            $matchingIdentifiers = collect($identifiers)
                ->filter(function ($candidate) use ($identifierPrefix) {
                    $system = data_get($candidate, 'system');

                    return is_string($system)
                        && str_starts_with($system, $identifierPrefix);
                })
                ->values();

            if ($matchingIdentifiers->count() !== 1) {
                throw new RuntimeException(
                    "Resource {$resourceType} harus memiliki tepat satu identifier recovery."
                );
            }

            $identifier = $matchingIdentifiers->first();

            $system = data_get($identifier, 'system');
            $value = data_get($identifier, 'value');

            if (
                ! is_string($system)
                || ! is_string($value)
                || $value === ''
            ) {
                throw new RuntimeException(
                    "Identifier resource {$resourceType} tidak valid."
                );
            }

            if (
                ! is_string($system)
                || $system === ''
                || (! is_string($value) && ! is_int($value))
                || (string) $value === ''
            ) {
                throw new RuntimeException(
                    "Identifier resource {$resourceType} tidak valid."
                );
            }

            $key = $resourceType.'|'.$system.'|'.$value;

            if (isset($expectedResources[$key])) {
                throw new RuntimeException(
                    "Identifier resource {$resourceType} duplikat dalam Bundle."
                );
            }

            $expectedResources[$key] = [
                'resource_type' => $resourceType,
                'system' => $system,
                'value' => (string) $value,
            ];
        }

        if ($expectedResources === []) {
            throw new RuntimeException(
                'Bundle tidak memiliki resource untuk recovery.'
            );
        }

        $foundResources = [];

        $resourceTypes = collect($expectedResources)
            ->pluck('resource_type')
            ->unique()
            ->values();

        foreach ($resourceTypes as $resourceType) {
            $results = $this->fetchAllSearchResults(
                $resourceType,
                $patientId,
                $encounterId
            );

            foreach ($results as $resource) {
                if (($resource['resourceType'] ?? null) !== $resourceType) {
                    throw new RuntimeException(
                        "Tipe resource hasil pencarian {$resourceType} tidak sesuai."
                    );
                }

                foreach ($expectedResources as $key => $expected) {
                    if ($expected['resource_type'] !== $resourceType) {
                        continue;
                    }

                    $matched = collect($resource['identifier'] ?? [])
                        ->contains(
                            fn ($identifier) =>
                                data_get($identifier, 'system') === $expected['system']
                                && (string) data_get($identifier, 'value') === $expected['value']
                        );

                    if (! $matched) {
                        continue;
                    }

                    $resourceId = $resource['id'] ?? null;

                    if (
                        ! is_string($resourceId)
                        || ! preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $resourceId)
                    ) {
                        throw new RuntimeException(
                            "ID resource {$resourceType} hasil pencarian tidak valid."
                        );
                    }

                    $foundResources[$key][] = [
                        'resource_type' => $resourceType,
                        'resource_id' => $resourceId,
                    ];
                }
            }
        }

        $foundCount = count($foundResources);

        if ($foundCount === 0) {
            return null;
        }

        if ($foundCount !== count($expectedResources)) {
            throw new RuntimeException(
                'Recovery SATUSEHAT menemukan resource secara parsial. POST Bundle dibatalkan untuk mencegah duplikasi.'
            );
        }

        $responseEntries = [];

        foreach ($expectedResources as $key => $expected) {
            $matches = $foundResources[$key] ?? [];

            if (count($matches) !== 1) {
                throw new RuntimeException(
                    "Recovery resource {$expected['resource_type']} menemukan jumlah hasil yang tidak valid."
                );
            }

            $responseEntries[] = [
                'response' => [
                    'status' => '200 OK',
                    'location' => $expected['resource_type']
                        .'/'
                        .$matches[0]['resource_id'],
                ],
            ];
        }

        return [
            'resourceType' => 'Bundle',
            'type' => 'transaction-response',
            'entry' => $responseEntries,
        ];
    }

    private function fetchAllSearchResults(
        string $resourceType,
        string $patientId,
        string $encounterId,
    ): array {
        $response = $this->satusehat->get(
            $resourceType,
            [
                'subject' => $patientId,
                'encounter' => $encounterId,
            ]
        );

        $resources = [];
        $visitedUrls = [];
        $pageCount = 0;
        $expectedTotal = null;

        while (true) {
            $pageCount++;

            if ($pageCount > 5) {
                throw new RuntimeException(
                    "Pagination {$resourceType} melebihi batas halaman."
                );
            }

            if (! $response->successful()) {
                throw new RuntimeException(
                    "Pencarian resource {$resourceType} gagal. HTTP status: "
                    .$response->status()
                );
            }

            $payload = $response->json();

            $pageTotal = $payload['total'] ?? null;

            if (! is_int($pageTotal) || $pageTotal < 0) {
                throw new RuntimeException(
                    "Total hasil pencarian {$resourceType} tidak valid."
                );
            }

            if ($expectedTotal === null) {
                $expectedTotal = $pageTotal;
            } elseif ($pageTotal !== $expectedTotal) {
                throw new RuntimeException(
                    "Total hasil pencarian {$resourceType} berubah selama pagination."
                );
            }

            if (
                ! is_array($payload)
                || ($payload['resourceType'] ?? null) !== 'Bundle'
                || ($payload['type'] ?? null) !== 'searchset'
                || (
                    array_key_exists('entry', $payload)
                    && ! is_array($payload['entry'])
                )
            ) {
                throw new RuntimeException(
                    "Respons pencarian {$resourceType} tidak valid atau tidak lengkap."
                );
            }

            $entries = $payload['entry'] ?? [];

            foreach ($entries as $entry) {
                $resource = $entry['resource'] ?? null;

                if (! is_array($resource)) {
                    throw new RuntimeException(
                        "Entry pencarian {$resourceType} tidak valid."
                    );
                }

                $resources[] = $resource;
            }

            $nextLink = collect($payload['link'] ?? [])
                ->firstWhere('relation', 'next');

            if ($nextLink === null) {
                break;
            }

            $nextUrl = $nextLink['url'] ?? null;

            if (
                ! is_string($nextUrl)
                || $nextUrl === ''
                || isset($visitedUrls[$nextUrl])
            ) {
                throw new RuntimeException(
                    "URL pagination {$resourceType} tidak valid atau berulang."
                );
            }

            $visitedUrls[$nextUrl] = true;

            $response = $this->satusehat->getNextPage(
                $resourceType,
                $nextUrl
            );
        }

        if ($expectedTotal !== count($resources)) {
            throw new RuntimeException(
                "Hasil pencarian {$resourceType} tidak lengkap. "
                ."Expected: {$expectedTotal}, received: ".count($resources).'.'
            );
        }

        return $resources;
    }

    private function validateTransactionResponse(
        array $bundle,
        array $payload,
    ): void {
        if (($payload['resourceType'] ?? null) !== 'Bundle') {
            throw new RuntimeException(
                'Respons SATUSEHAT bukan resource Bundle.'
            );
        }

        if (($payload['type'] ?? null) !== 'transaction-response') {
            throw new RuntimeException(
                'Respons SATUSEHAT bukan transaction-response.'
            );
        }

        $requestEntries = $bundle['entry'] ?? [];
        $responseEntries = $payload['entry'] ?? [];

        if (
            ! is_array($requestEntries)
            || ! is_array($responseEntries)
            || count($requestEntries) === 0
            || count($requestEntries) !== count($responseEntries)
        ) {
            throw new RuntimeException(
                'Jumlah entry respons SATUSEHAT tidak sesuai dengan request Bundle.'
            );
        }

        foreach ($requestEntries as $index => $requestEntry) {
            $responseEntry = $responseEntries[$index] ?? null;

            if (! is_array($responseEntry)) {
                throw new RuntimeException(
                    "Entry respons Bundle ke-{$index} tidak valid."
                );
            }

            $requestResourceType = data_get(
                $requestEntry,
                'resource.resourceType'
            );

            $status = data_get($responseEntry, 'response.status');

            if (
                ! is_string($status)
                || ! preg_match('/^2\d{2}\b/', $status)
            ) {
                throw new RuntimeException(
                    "Resource {$requestResourceType} pada entry ke-{$index} gagal diproses SATUSEHAT."
                );
            }

            $location = data_get(
                $responseEntry,
                'response.location'
            );

            if (! is_string($location) || $location === '') {
                throw new RuntimeException(
                    "Lokasi resource {$requestResourceType} tidak tersedia pada respons SATUSEHAT."
                );
            }

            $this->resourceIdentityFromLocation(
                $location,
                $requestResourceType
            );
        }
    }

    private function resourceIdentityFromLocation(
        string $location,
        string $expectedResourceType,
    ): string {
        $path = parse_url($location, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException(
                "Lokasi resource {$expectedResourceType} tidak valid."
            );
        }

        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            fn (string $segment) => $segment !== ''
        ));

        $resourceTypeIndex = array_search(
            $expectedResourceType,
            $segments,
            true
        );

        if ($resourceTypeIndex === false) {
            throw new RuntimeException(
                "Resource type {$expectedResourceType} tidak ditemukan pada lokasi respons."
            );
        }

        $resourceId = $segments[$resourceTypeIndex + 1] ?? null;

        if (
            ! is_string($resourceId)
            || ! preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $resourceId)
        ) {
            throw new RuntimeException(
                "ID resource {$expectedResourceType} pada lokasi respons tidak valid."
            );
        }

        $remainingSegments = array_slice(
            $segments,
            $resourceTypeIndex + 2
        );

        if (
            $remainingSegments !== []
            && (
                count($remainingSegments) !== 2
                || $remainingSegments[0] !== '_history'
                || ! preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $remainingSegments[1])
            )
        ) {
            throw new RuntimeException(
                "Format lokasi resource {$expectedResourceType} tidak valid."
            );
        }

        return $resourceId;
    }

    private function storeResourceIds(
        Registration $registration,
        array $bundle,
        array $payload,
    ): void {
        DB::transaction(function () use (
            $registration,
            $bundle,
            $payload
        ) {
            $lockedRegistration = Registration::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            $medicalRecord = $lockedRegistration->medicalRecord()
                ->lockForUpdate()
                ->firstOrFail();

            $medicalRecord->load([
                'icd10Codes',
                'prescription.items',
            ]);

            $prescriptionItems = $medicalRecord->prescription
                ?->items
                ->keyBy('id');

            $medicalRecordUpdates = [];

            foreach ($bundle['entry'] as $index => $requestEntry) {
                $resource = $requestEntry['resource'];
                $responseEntry = $payload['entry'][$index];

                $location = data_get(
                    $responseEntry,
                    'response.location'
                );

                $resourceType = data_get(
                    $requestEntry,
                    'resource.resourceType'
                );

                if (! is_string($resourceType) || $resourceType === '') {
                    throw new RuntimeException(
                        'Resource type pada request Bundle tidak valid.'
                    );
                }

                if (! is_string($location) || $location === '') {
                    throw new RuntimeException(
                        "Lokasi resource {$resourceType} tidak tersedia."
                    );
                }

                $resourceId = $this->resourceIdentityFromLocation(
                    $location,
                    $resourceType
                );

                if ($resourceType === 'Condition') {
                    $this->storeConditionId(
                        $medicalRecord,
                        $resource,
                        $resourceId,
                    );

                    continue;
                }

                if ($resourceType === 'MedicationRequest') {
                    $this->storeMedicationRequestId(
                        $prescriptionItems,
                        $resource,
                        $resourceId,
                    );

                    continue;
                }

                if ($resourceType === 'Observation') {
                    $medicalRecordUpdates['satusehat_observation_id'] =
                        $resourceId;

                    continue;
                }

                if ($resourceType === 'Composition') {
                    $medicalRecordUpdates['satusehat_composition_id'] =
                        $resourceId;
                }
            }

            $medicalRecordUpdates['satusehat_bundle_synced_at'] = now();

            $medicalRecord->update($medicalRecordUpdates);
        });
    }

    private function storeConditionId(
        $medicalRecord,
        array $resource,
        string $resourceId,
    ): void {
        $identifiers = $resource['identifier'] ?? [];

        $identifier = collect($identifiers)->first(
            fn ($item) =>
                is_array($item)
                && str_contains(
                    $item['system'] ?? '',
                    '/condition/'
                )
        );

        $pivotId = data_get($identifier, 'value');

        if (! is_string($pivotId) && ! is_int($pivotId)) {
            throw new RuntimeException(
                'Identifier diagnosis pada resource Condition tidak valid.'
            );
        }

        $updated = DB::table('medical_record_icd10_codes')
            ->where('id', $pivotId)
            ->where('medical_record_id', $medicalRecord->id)
            ->update([
                'satusehat_condition_id' => $resourceId,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            $existing = DB::table('medical_record_icd10_codes')
                ->where('id', $pivotId)
                ->where('medical_record_id', $medicalRecord->id)
                ->where('satusehat_condition_id', $resourceId)
                ->exists();

            if (! $existing) {
                throw new RuntimeException(
                    'Diagnosis lokal tidak ditemukan untuk resource Condition.'
                );
            }
        }
    }

    private function storeMedicationRequestId(
        $prescriptionItems,
        array $resource,
        string $resourceId,
    ): void {
        $identifiers = $resource['identifier'] ?? [];

        $itemIdentifier = collect($identifiers)->first(
            fn (array $identifier) =>
                str_contains(
                    $identifier['system'] ?? '',
                    '/prescription-item/'
                )
        );

        $itemId = data_get($itemIdentifier, 'value');

        if (! $itemId || ! $prescriptionItems?->has($itemId)) {
            throw new RuntimeException(
                'PrescriptionItem tidak ditemukan untuk MedicationRequest.'
            );
        }

        $item = $prescriptionItems->get($itemId);

        $item->update([
            'satusehat_medication_request_id' => $resourceId,
            'satusehat_synced_at' => now(),
        ]);
    }

    private function writeSyncLog(
        Registration $registration,
        string $status,
        ?array $bundle = null,
        ?array $response = null,
        ?string $errorMessage = null,
    ): void {
        try {
            $resourceTypes = collect($bundle['entry'] ?? [])
                ->map(fn (array $entry) =>
                    data_get($entry, 'resource.resourceType')
                )
                ->filter()
                ->values()
                ->all();

            $responseLocations = collect($response['entry'] ?? [])
                ->map(fn (array $entry) =>
                    data_get($entry, 'response.location')
                )
                ->filter()
                ->values()
                ->all();

            SatusehatSyncLog::create([
                'resource_type' => 'Bundle',
                'resource_id' => $registration->id,
                'status' => $status,
                'payload' => $bundle
                    ? json_encode([
                        'resource_types' => $resourceTypes,
                        'entry_count' => count($resourceTypes),
                    ])
                    : null,
                'response' => $response
                    ? json_encode([
                        'resource_locations' => $responseLocations,
                    ])
                    : null,
                'error_message' => $errorMessage
                    ? mb_substr($errorMessage, 0, 2000)
                    : null,
            ]);
        } catch (Throwable $loggingException) {
            report($loggingException);
        }
    }
}
