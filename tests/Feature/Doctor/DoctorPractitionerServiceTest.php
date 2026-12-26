<?php

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\Satusehat\SatusehatPractitionerService;
use App\Services\Satusehat\SatusehatService;
use Database\Seeders\RolePermissionSeeder;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $this->doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-0001',
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'old-practitioner-id',
        'satusehat_synced_at' => now()->subDay(),
        'is_active' => true,
    ]);

    $this->api = Mockery::mock(SatusehatService::class);

    $this->service = new SatusehatPractitionerService(
        $this->api
    );
});

test('practitioner sync requires a doctor nik', function () {
    $this->doctor->update([
        'nik' => null,
    ]);

    $this->api->shouldNotReceive('get');

    expect(fn () => $this->service->sync($this->doctor))
        ->toThrow(
            RuntimeException::class,
            'Doctor NIK is required.'
        );

    $this->assertDatabaseHas('doctors', [
        'id' => $this->doctor->id,
        'satusehat_practitioner_id' => 'old-practitioner-id',
    ]);
});

test('practitioner not found preserves existing identity', function () {
    $response = new Response(
        new PsrResponse(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['entry' => []])
        )
    );

    $originalSyncedAt = $this->doctor
        ->getRawOriginal('satusehat_synced_at');

    $this->api->shouldReceive('get')
        ->once()
        ->with('/Practitioner', [
            'identifier' => 'https://fhir.kemkes.go.id/id/nik|3301010101010001',
        ])
        ->andReturn($response);

    expect(fn () => $this->service->sync($this->doctor))
        ->toThrow(
            RuntimeException::class,
            'Practitioner not found.'
        );

    $this->doctor->refresh();

    expect($this->doctor->satusehat_practitioner_id)
        ->toBe('old-practitioner-id')
        ->and($this->doctor->getRawOriginal('satusehat_synced_at'))
        ->toBe($originalSyncedAt);
});

test('failed practitioner http response preserves existing identity', function () {
    $response = new Response(
        new PsrResponse(
            500,
            ['Content-Type' => 'application/json'],
            json_encode(['message' => 'API failure'])
        )
    );

    $originalSyncedAt = $this->doctor
        ->getRawOriginal('satusehat_synced_at');

    $this->api->shouldReceive('get')
        ->once()
        ->andReturn($response);

    expect(fn () => $this->service->sync($this->doctor))
        ->toThrow(RequestException::class);

    $this->doctor->refresh();

    expect($this->doctor->satusehat_practitioner_id)
        ->toBe('old-practitioner-id')
        ->and($this->doctor->getRawOriginal('satusehat_synced_at'))
        ->toBe($originalSyncedAt);
});

test('successful practitioner sync stores identity and timestamp', function () {
    $response = new Response(
        new PsrResponse(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'entry' => [
                    [
                        'resource' => [
                            'id' => 'new-practitioner-id',
                        ],
                    ],
                ],
            ])
        )
    );

    $this->api->shouldReceive('get')
        ->once()
        ->with('/Practitioner', [
            'identifier' => 'https://fhir.kemkes.go.id/id/nik|3301010101010001',
        ])
        ->andReturn($response);

    $this->freezeSecond();

    $result = $this->service->sync($this->doctor);

    expect($result->satusehat_practitioner_id)
        ->toBe('new-practitioner-id')
        ->and($result->satusehat_synced_at->toDateTimeString())
        ->toBe(now()->toDateTimeString());

    $this->assertDatabaseHas('doctors', [
        'id' => $this->doctor->id,
        'satusehat_practitioner_id' => 'new-practitioner-id',
    ]);
});
