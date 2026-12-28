<?php

use App\Services\Satusehat\Resources\CompositionResource;
use App\Services\Satusehat\Resources\ConditionResource;
use App\Services\Satusehat\Resources\ObservationResource;
use Tests\Support\Satusehat\SatusehatBundleTestSupport;

uses(SatusehatBundleTestSupport::class);

beforeEach(function () {
    $this->setUpBundleTestScenario();
});

it('stores all resource identities using their actual identifiers', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Condition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                            'value' => $this->primaryDiagnosisPivotId,
                        ],
                    ],
                    'code' => [
                        'coding' => [
                            ['code' => 'R50.9'],
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'Condition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                            'value' => $this->secondaryDiagnosisPivotId,
                        ],
                    ],
                    'code' => [
                        'coding' => [
                            ['code' => 'R51.9'],
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'Observation',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/observation/ORG-TEST-001',
                            'value' => (string) $this->medicalRecord->id,
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'MedicationRequest',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/prescription-item/ORG-TEST-001',
                            'value' => (string) $this->itemOne->id,
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'MedicationRequest',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/prescription-item/ORG-TEST-001',
                            'value' => (string) $this->itemTwo->id,
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'Composition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
                            'value' => (string) $this->medicalRecord->id,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $responsePayload = $this->bundleTestPayload([
        $this->bundleResponseEntry('Condition', 'CONDITION-001'),
        $this->bundleResponseEntry('Condition', 'CONDITION-002'),
        $this->bundleResponseEntry('Observation', 'OBSERVATION-001'),
        $this->bundleResponseEntry('MedicationRequest', 'REQUEST-001'),
        $this->bundleResponseEntry('MedicationRequest', 'REQUEST-002'),
        $this->bundleResponseEntry('Composition', 'COMPOSITION-001'),
    ]);

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->with('', $bundle)
        ->andReturn($this->bundleHttpResponse(200, $responsePayload));

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'medical_record_id' => $this->medicalRecord->id,
        'icd10_code_id' => $this->primaryDiagnosis->id,
        'satusehat_condition_id' => 'CONDITION-001',
    ]);

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'medical_record_id' => $this->medicalRecord->id,
        'icd10_code_id' => $this->secondaryDiagnosis->id,
        'satusehat_condition_id' => 'CONDITION-002',
    ]);

    $this->assertDatabaseHas('prescription_items', [
        'id' => $this->itemOne->id,
        'satusehat_medication_request_id' => 'REQUEST-001',
    ]);

    $this->assertDatabaseHas('prescription_items', [
        'id' => $this->itemTwo->id,
        'satusehat_medication_request_id' => 'REQUEST-002',
    ]);

    $this->assertDatabaseHas('medical_records', [
        'id' => $this->medicalRecord->id,
        'satusehat_observation_id' => 'OBSERVATION-001',
        'satusehat_composition_id' => 'COMPOSITION-001',
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'success',
    ]);
});

it('rejects an incomplete transaction response without storing resource identities', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Condition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                            'value' => $this->primaryDiagnosisPivotId,
                        ],
                    ],
                    'code' => [
                        'coding' => [
                            ['code' => 'R50.9'],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->andReturn($this->bundleHttpResponse(200, [
            'resourceType' => 'Bundle',
            'type' => 'transaction-response',
            'entry' => [],
        ]));

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'medical_record_id' => $this->medicalRecord->id,
        'icd10_code_id' => $this->primaryDiagnosis->id,
        'satusehat_condition_id' => null,
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});

it('stores resource identity from an absolute transaction response location', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Composition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
                            'value' => (string) $this->medicalRecord->id,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $responsePayload = $this->bundleTestPayload([
        [
            'response' => [
                'status' => '201 Created',
                'location' => 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1/Composition/COMPOSITION-ABSOLUTE-001/_history/1',
            ],
        ],
    ]);

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->with('', $bundle)
        ->andReturn($this->bundleHttpResponse(200, $responsePayload));

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('medical_records', [
        'id' => $this->medicalRecord->id,
        'satusehat_composition_id' => 'COMPOSITION-ABSOLUTE-001',
    ]);
});

it('rejects a malformed transaction response resource location', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Composition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
                            'value' => (string) $this->medicalRecord->id,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $responsePayload = $this->bundleTestPayload([
        [
            'response' => [
                'status' => '201 Created',
                'location' => 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1/Observation/OBSERVATION-INVALID-001/_history/1',
            ],
        ],
    ]);

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->with('', $bundle)
        ->andReturn($this->bundleHttpResponse(200, $responsePayload));

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('medical_records', [
        'id' => $this->medicalRecord->id,
        'satusehat_composition_id' => null,
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});

it('rolls back all resource identity updates when one resource cannot be mapped', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Condition',
                    'code' => [
                        'coding' => [
                            ['code' => 'R50.9'],
                        ],
                    ],
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                            'value' => $this->primaryDiagnosisPivotId,
                        ],
                    ],
                ],
            ],
            [
                'resource' => [
                    'resourceType' => 'MedicationRequest',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/prescription-item/ORG-TEST-001',
                            'value' => '999999',
                        ],
                    ],
                ],
            ],
        ],
    ];

    $responsePayload = $this->bundleTestPayload([
        $this->bundleResponseEntry('Condition', 'CONDITION-ROLLBACK'),
        $this->bundleResponseEntry('MedicationRequest', 'REQUEST-ROLLBACK'),
    ]);

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->andReturn($this->bundleHttpResponse(200, $responsePayload));

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'medical_record_id' => $this->medicalRecord->id,
        'icd10_code_id' => $this->primaryDiagnosis->id,
        'satusehat_condition_id' => null,
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});

it('records failure when SATUSEHAT rejects the bundle request', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Composition',
                    'identifier' => [
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
                            'value' => (string) $this->medicalRecord->id,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->andReturn($bundle);

    $this->api->shouldReceive('post')
        ->once()
        ->andReturn($this->bundleHttpResponse(500, [
            'message' => 'API failure',
        ]));

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});
