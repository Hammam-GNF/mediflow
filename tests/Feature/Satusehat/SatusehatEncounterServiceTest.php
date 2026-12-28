<?php

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Satusehat\SatusehatEncounterService;
use App\Services\Satusehat\SatusehatService;
use Database\Seeders\RolePermissionSeeder;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    Setting::updateOrCreate(
        ['key' => 'satusehat_organization_id'],
        ['value' => 'ORG-TEST-001']
    );

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $this->polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
        'satusehat_location_id' => 'LOCATION-TEST-001',
    ]);

    $this->doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-SATUSEHAT-001',
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'PRACTITIONER-TEST-001',
        'is_active' => true,
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-SATUSEHAT-001',
        'name' => 'SATUSEHAT Test Patient',
        'gender' => 'male',
        'satusehat_patient_id' => 'PATIENT-TEST-001',
        'is_active' => true,
    ]);

    $registrationDate = now()->subHours(2);

    $this->registration = Registration::create([
        'registration_number' => 'REG-SATUSEHAT-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => $registrationDate,
        'status' => 'completed',
    ]);

    $this->queue = Queue::create([
        'registration_id' => $this->registration->id,
        'queue_number' => 'QUEUE-SATUSEHAT-001',
        'queue_date' => now(),
        'status' => 'done',
        'started_at' => now()->subHour(),
    ]);

    MedicalRecord::create([
        'registration_id' => $this->registration->id,
        'chief_complaint' => 'Fever',
        'diagnosis' => 'Fever',
        'examined_at' => now(),
    ]);

    $this->api = Mockery::mock(SatusehatService::class);

    $this->service = new SatusehatEncounterService(
        $this->api
    );
});

function encounterResponse(int $status, array $body): Response
{
    return new Response(
        new PsrResponse(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode($body)
        )
    );
}

function encounterSearchResponse(
    array $encounters = [],
    array $links = [],
    ?int $total = null
): Response {
    return new Response(
        new PsrResponse(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'resourceType' => 'Bundle',
                'type' => 'searchset',
                'total' => $total ?? count($encounters),
                'link' => $links,
                'entry' => array_map(
                    fn (array $encounter) => [
                        'resource' => $encounter,
                    ],
                    $encounters
                ),
            ])
        )
    );
}

function matchingEncounter(string $id): array
{
    return [
        'resourceType' => 'Encounter',
        'id' => $id,
        'identifier' => [[
            'system' => 'http://sys-ids.kemkes.go.id/encounter/ORG-TEST-001',
            'value' => 'REG-SATUSEHAT-001',
        ]],
    ];
}

it('creates encounter and stores the returned identity', function () {
    $this->api->shouldReceive('get')
    ->once()
    ->with('/Encounter', [
        'subject' => 'PATIENT-TEST-001',
    ])
    ->andReturn(encounterSearchResponse());

    $this->api->shouldReceive('post')
        ->once()
        ->withArgs(function ($endpoint, $payload) {
            return $endpoint === '/Encounter'
                && $payload['resourceType'] === 'Encounter'
                && $payload['status'] === 'finished'
                && $payload['subject']['reference'] === 'Patient/PATIENT-TEST-001'
                && $payload['participant'][0]['individual']['reference']
                    === 'Practitioner/PRACTITIONER-TEST-001'
                && str_ends_with(
                    $payload['period']['start'],
                    '+00:00'
                );
        })
        ->andReturn(
            encounterResponse(201, [
                'resourceType' => 'Encounter',
                'id' => 'ENCOUNTER-TEST-001',
            ])
        );

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'ENCOUNTER-TEST-001',
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Encounter',
        'resource_id' => $this->registration->id,
        'status' => 'success',
    ]);
});

it('does not send encounter again when identity already exists', function () {
    $this->registration->update([
        'satusehat_encounter_id' => 'EXISTING-ENCOUNTER-001',
    ]);

    $this->api->shouldNotReceive('post');

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'EXISTING-ENCOUNTER-001',
    ]);

    $this->assertDatabaseCount('satusehat_sync_logs', 0);
});

it('records failure when patient identity is missing', function () {
    $this->patient->update([
        'satusehat_patient_id' => null,
    ]);

    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(
            RuntimeException::class,
            'SATUSEHAT Patient ID is not configured.'
        );

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Encounter',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});

it('records failure when SATUSEHAT rejects encounter request', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->with('/Encounter', [
            'subject' => 'PATIENT-TEST-001',
        ])
        ->andReturn(encounterSearchResponse());

    $this->api->shouldReceive('post')
        ->once()
        ->andReturn(
            encounterResponse(500, [
                'message' => 'API failure',
            ])
        );

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Encounter',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);

    $this->assertDatabaseMissing('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'ENCOUNTER-TEST-001',
    ]);
});

it('rejects successful response without encounter identity', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->with('/Encounter', [
            'subject' => 'PATIENT-TEST-001',
        ])
        ->andReturn(encounterSearchResponse());

    $this->api->shouldReceive('post')
        ->once()
        ->andReturn(
            encounterResponse(201, [
                'resourceType' => 'Encounter',
            ])
        );

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(
            RuntimeException::class,
            'SATUSEHAT returned a successful response without an Encounter ID.'
        );

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Encounter',
        'resource_id' => $this->registration->id,
        'status' => 'failed',
    ]);
});

it('reuses an existing encounter found by patient and registration identifier', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->with('/Encounter', [
            'subject' => 'PATIENT-TEST-001',
        ])
        ->andReturn(
            encounterSearchResponse([
                matchingEncounter('RECOVERED-ENCOUNTER-001'),
            ])
        );

    $this->api->shouldNotReceive('post');

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'RECOVERED-ENCOUNTER-001',
    ]);

    $this->assertDatabaseHas('satusehat_sync_logs', [
        'resource_type' => 'Encounter',
        'resource_id' => $this->registration->id,
        'status' => 'success',
    ]);
});

it('rejects multiple matching encounters without creating another', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->andReturn(
            encounterSearchResponse([
                matchingEncounter('ENCOUNTER-DUPLICATE-001'),
                matchingEncounter('ENCOUNTER-DUPLICATE-002'),
            ])
        );

    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(
            RuntimeException::class,
            'Multiple SATUSEHAT Encounters match this registration identifier.'
        );

    $this->assertDatabaseMissing('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'ENCOUNTER-DUPLICATE-001',
    ]);
});

it('does not create encounter when search request fails', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->andReturn(
            encounterResponse(500, [
                'message' => 'Search failed',
            ])
        );

    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(
            RuntimeException::class,
            'SATUSEHAT Encounter search failed. HTTP status: 500'
        );
});

it('does not create encounter when search results are incomplete', function () {
    $this->api->shouldReceive('get')
        ->once()
        ->andReturn(
            encounterSearchResponse(
                encounters: [],
                links: [[
                    'relation' => 'next',
                    'url' => 'https://example.invalid/Encounter?page=2',
                ]],
                total: 2,
            )
        );

    $this->api->shouldNotReceive('post');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(
            RuntimeException::class,
            'SATUSEHAT Encounter search returned incomplete results.'
        );
});

it('recovers an encounter after a previous post timed out', function () {
    $this->api->shouldReceive('get')
        ->twice()
        ->andReturn(
            encounterSearchResponse(),
            encounterSearchResponse([
                matchingEncounter('TIMEOUT-RECOVERED-001'),
            ])
        );

    $this->api->shouldReceive('post')
        ->once()
        ->andThrow(
            new RuntimeException('Simulated connection timeout.')
        );

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->service->sync($this->registration);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'TIMEOUT-RECOVERED-001',
    ]);
});
