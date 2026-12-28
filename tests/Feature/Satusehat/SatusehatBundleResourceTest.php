<?php

use App\Services\Satusehat\Resources\CompositionResource;
use App\Services\Satusehat\Resources\ConditionResource;
use App\Services\Satusehat\Resources\ObservationResource;
use Tests\Support\Satusehat\SatusehatBundleTestSupport;

uses(SatusehatBundleTestSupport::class);

beforeEach(function () {
    $this->setUpBundleTestScenario();
});

it('builds conditions with stable identifiers for each diagnosis', function () {
    $resource = new ConditionResource();

    $conditions = $resource->make($this->medicalRecord);

    $this->assertCount(2, $conditions);

    $this->medicalRecord->load('icd10Codes');

    $diagnoses = $this->medicalRecord->icd10Codes
        ->keyBy('code');

    $primary = $diagnoses->get('R50.9');
    $secondary = $diagnoses->get('R51.9');

    $this->assertNotNull($primary);
    $this->assertNotNull($secondary);

    $this->assertSame(
        'http://sys-ids.kemkes.go.id/condition/ORG-TEST-001',
        $conditions[0]['identifier'][0]['system']
    );

    $this->assertSame(
        (string) $primary->pivot->id,
        $conditions[0]['identifier'][0]['value']
    );

    $this->assertSame(
        (string) $secondary->pivot->id,
        $conditions[1]['identifier'][0]['value']
    );

    $this->assertNotSame(
        $conditions[0]['identifier'][0]['value'],
        $conditions[1]['identifier'][0]['value']
    );
});

it('builds observation with a stable identifier and valid vital sign components', function () {
    $this->medicalRecord->forceFill([
        'height' => 170,
        'weight' => 65,
        'body_temperature' => 37,
        'heart_rate' => 80,
        'respiratory_rate' => 18,
        'blood_pressure' => '120/80',
    ])->save();

    $resource = new ObservationResource();

    $observation = $resource->make($this->medicalRecord);

    $this->assertNotNull($observation);

    $this->assertSame(
        'http://sys-ids.kemkes.go.id/observation/ORG-TEST-001',
        $observation['identifier'][0]['system']
    );

    $this->assertSame(
        (string) $this->medicalRecord->id,
        $observation['identifier'][0]['value']
    );

    $this->assertCount(5, $observation['component']);

    foreach ($observation['component'] as $component) {
        $this->assertArrayHasKey('valueQuantity', $component);
        $this->assertArrayNotHasKey('valueString', $component);
    }

    $this->assertStringNotContainsString(
        '85354-9',
        json_encode($observation)
    );
});

it('builds composition with a stable identifier and supplied references', function () {
    $resource = new CompositionResource();

    $references = [
        'conditions' => [
            'urn:uuid:condition-primary',
            'urn:uuid:condition-secondary',
        ],
        'observation' => 'urn:uuid:observation-vitals',
        'medication_requests' => [
            'urn:uuid:medication-request-one',
            'urn:uuid:medication-request-two',
        ],
    ];

    $composition = $resource->make(
        $this->medicalRecord,
        $references
    );

    $this->assertSame(
        'http://sys-ids.kemkes.go.id/composition/ORG-TEST-001',
        $composition['identifier'][0]['system']
    );

    $this->assertSame(
        (string) $this->medicalRecord->id,
        $composition['identifier'][0]['value']
    );

    $this->assertCount(3, $composition['section']);

    $this->assertSame(
        'urn:uuid:condition-primary',
        $composition['section'][0]['entry'][0]['reference']
    );

    $this->assertSame(
        'urn:uuid:observation-vitals',
        $composition['section'][1]['entry'][0]['reference']
    );

    $this->assertSame(
        'urn:uuid:medication-request-one',
        $composition['section'][2]['entry'][0]['reference']
    );
});
