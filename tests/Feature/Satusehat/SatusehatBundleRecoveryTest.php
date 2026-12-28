<?php

use Illuminate\Http\Client\Response;
use Tests\Support\Satusehat\SatusehatBundleTestSupport;

uses(SatusehatBundleTestSupport::class);

beforeEach(function () {
    $this->setUpBundleTestScenario();
});

it('recovers all existing resources without posting a duplicate bundle', function () {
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

    $searchResponse = function (array $resources): Response {
        return $this->bundleHttpResponse(200, [
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => count($resources),
            'entry' => array_map(
                fn (array $resource) => ['resource' => $resource],
                $resources
            ),
        ]);
    };

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldReceive('get')
        ->once()
        ->with('Condition', [
            'subject' => 'PATIENT-BUNDLE-001',
            'encounter' => 'ENCOUNTER-BUNDLE-001',
        ])
        ->andReturn($searchResponse([
            [
                'resourceType' => 'Condition',
                'id' => 'CONDITION-RECOVERED-001',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                        'value' => $this->primaryDiagnosisPivotId,
                    ],
                ],
            ],
            [
                'resourceType' => 'Condition',
                'id' => 'CONDITION-RECOVERED-002',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                        'value' => $this->secondaryDiagnosisPivotId,
                    ],
                ],
            ],
        ]));

    $this->api->shouldReceive('get')
        ->once()
        ->with('Observation', [
            'subject' => 'PATIENT-BUNDLE-001',
            'encounter' => 'ENCOUNTER-BUNDLE-001',
        ])
        ->andReturn($searchResponse([
            [
                'resourceType' => 'Observation',
                'id' => 'OBSERVATION-RECOVERED-001',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/observation/ORG-TEST-001',
                        'value' => (string) $this->medicalRecord->id,
                    ],
                ],
            ],
        ]));

    $this->api->shouldReceive('get')
        ->once()
        ->with('MedicationRequest', [
            'subject' => 'PATIENT-BUNDLE-001',
            'encounter' => 'ENCOUNTER-BUNDLE-001',
        ])
        ->andReturn($searchResponse([
            [
                'resourceType' => 'MedicationRequest',
                'id' => 'REQUEST-RECOVERED-001',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/prescription-item/ORG-TEST-001',
                        'value' => (string) $this->itemOne->id,
                    ],
                ],
            ],
            [
                'resourceType' => 'MedicationRequest',
                'id' => 'REQUEST-RECOVERED-002',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/prescription-item/ORG-TEST-001',
                        'value' => (string) $this->itemTwo->id,
                    ],
                ],
            ],
        ]));

    $this->api->shouldReceive('get')
        ->once()
        ->with('Composition', [
            'subject' => 'PATIENT-BUNDLE-001',
            'encounter' => 'ENCOUNTER-BUNDLE-001',
        ])
        ->andReturn($searchResponse([
            [
                'resourceType' => 'Composition',
                'id' => 'COMPOSITION-RECOVERED-001',
                'identifier' => [
                    [
                        'system' => 'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
                        'value' => (string) $this->medicalRecord->id,
                    ],
                ],
            ],
        ]));

    $this->api->shouldNotReceive('post');

    $result = $this->service->sync($this->registration);

    expect($result['type'])->toBe('transaction-response');

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'id' => $this->primaryDiagnosisPivotId,
        'satusehat_condition_id' => 'CONDITION-RECOVERED-001',
    ]);

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'id' => $this->secondaryDiagnosisPivotId,
        'satusehat_condition_id' => 'CONDITION-RECOVERED-002',
    ]);

    $this->assertDatabaseHas('prescription_items', [
        'id' => $this->itemOne->id,
        'satusehat_medication_request_id' => 'REQUEST-RECOVERED-001',
    ]);

    $this->assertDatabaseHas('prescription_items', [
        'id' => $this->itemTwo->id,
        'satusehat_medication_request_id' => 'REQUEST-RECOVERED-002',
    ]);

    $this->assertDatabaseHas('medical_records', [
        'id' => $this->medicalRecord->id,
        'satusehat_observation_id' => 'OBSERVATION-RECOVERED-001',
        'satusehat_composition_id' => 'COMPOSITION-RECOVERED-001',
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Bundle',
        'resource_id' => $this->registration->id,
        'status' => 'success',
    ]);
});

it('rejects recovery when the expected identifier is missing', function () {
    $bundle = [
        'resourceType' => 'Bundle',
        'type' => 'transaction',
        'entry' => [
            [
                'resource' => [
                    'resourceType' => 'Condition',
                    'identifier' => [
                        [
                            'system' => 'http://example.com/condition',
                            'value' => '123',
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldNotReceive('get');
    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);
});

it('rejects recovery when multiple matching identifiers exist', function () {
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
                            'value' => '123',
                        ],
                        [
                            'system' => 'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
                            'value' => '456',
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldNotReceive('get');
    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);
});

it('rejects incomplete search results when bundle total does not match received entries', function () {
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
                            'value' => (string) $this->primaryDiagnosisPivotId,
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->bundleBuilder->shouldReceive('make')
        ->once()
        ->with($this->registration)
        ->andReturn($bundle);

    $this->api->shouldReceive('get')
        ->once()
        ->with('Condition', [
            'subject' => 'PATIENT-BUNDLE-001',
            'encounter' => 'ENCOUNTER-BUNDLE-001',
        ])
        ->andReturn($this->bundleHttpResponse(200, [
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => 3,
            'entry' => [
                [
                    'resource' => [
                        'resourceType' => 'Condition',
                        'id' => 'CONDITION-001',
                    ],
                ],
                [
                    'resource' => [
                        'resourceType' => 'Condition',
                        'id' => 'CONDITION-002',
                    ],
                ],
            ],
        ]));

    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);
});
