<?php

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Satusehat\SatusehatBundleService;
use App\Services\Satusehat\SatusehatEncounterService;
use App\Services\Satusehat\SatusehatSyncService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
        'satusehat_location_id' => 'LOCATION-SYNC-001',
    ]);

    $doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-SYNC-001',
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'PRACTITIONER-SYNC-001',
        'is_active' => true,
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-SYNC-001',
        'name' => 'Sync Test Patient',
        'gender' => 'male',
        'satusehat_patient_id' => 'PATIENT-SYNC-001',
        'is_active' => true,
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-SYNC-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now()->subHours(2),
        'status' => 'completed',
        'satusehat_sync_status' => 'pending',
    ]);

    $this->encounterService = Mockery::mock(
        SatusehatEncounterService::class
    );

    $this->bundleService = Mockery::mock(
        SatusehatBundleService::class
    );

    $this->service = new SatusehatSyncService(
        $this->encounterService,
        $this->bundleService,
    );
});

it('marks registration successful when encounter and bundle synchronization succeed', function () {
    $this->encounterService->shouldReceive('sync')
        ->once()
        ->with(Mockery::type(Registration::class));

    $this->bundleService->shouldReceive('sync')
        ->once()
        ->with(Mockery::type(Registration::class))
        ->andReturn([
            'status' => 'success',
        ]);

    $result = $this->service->sync($this->registration);

    expect($result['status'])->toBe('success');

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_sync_status' => 'success',
        'satusehat_error_message' => null,
    ]);

    expect(
        $this->registration->fresh()->satusehat_synced_at
    )->not->toBeNull();
});

it('does not synchronize bundle when encounter synchronization fails', function () {
    $this->encounterService->shouldReceive('sync')
        ->once()
        ->andThrow(new RuntimeException('Encounter failed.'));

    $this->bundleService->shouldNotReceive('sync');

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class, 'Encounter failed.');

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_sync_status' => 'failed',
        'satusehat_synced_at' => null,
    ]);
});

it('marks registration failed when bundle synchronization fails', function () {
    $this->encounterService->shouldReceive('sync')
        ->once();

    $this->bundleService->shouldReceive('sync')
        ->once()
        ->andThrow(new RuntimeException('Bundle failed.'));

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class, 'Bundle failed.');

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_sync_status' => 'failed',
        'satusehat_synced_at' => null,
    ]);
});

it('retries failed synchronization and reuses an existing encounter identity', function () {
    $encounterCalls = 0;
    $bundleCalls = 0;

    $this->encounterService->shouldReceive('sync')
        ->twice()
        ->andReturnUsing(function (Registration $registration) use (&$encounterCalls) {
            $encounterCalls++;

            if ($registration->satusehat_encounter_id === null) {
                $registration->update([
                    'satusehat_encounter_id' => 'ENCOUNTER-SYNC-001',
                ]);
            }
        });

    $this->bundleService->shouldReceive('sync')
        ->twice()
        ->andReturnUsing(function () use (&$bundleCalls) {
            $bundleCalls++;

            if ($bundleCalls === 1) {
                throw new RuntimeException('Temporary Bundle failure.');
            }

            return [
                'status' => 'success',
            ];
        });

    expect(fn () => $this->service->sync($this->registration))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'ENCOUNTER-SYNC-001',
        'satusehat_sync_status' => 'failed',
    ]);

    $result = $this->service->sync($this->registration);

    expect($result['status'])->toBe('success');
    expect($encounterCalls)->toBe(2);
    expect($bundleCalls)->toBe(2);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_encounter_id' => 'ENCOUNTER-SYNC-001',
        'satusehat_sync_status' => 'success',
    ]);
});

it('skips synchronization when registration is already successful', function () {
    $this->registration->update([
        'satusehat_sync_status' => 'success',
        'satusehat_synced_at' => now(),
    ]);

    $this->encounterService->shouldNotReceive('sync');
    $this->bundleService->shouldNotReceive('sync');

    $result = $this->service->sync($this->registration);

    expect($result['status'])->toBe('already_synced');

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_sync_status' => 'success',
    ]);
});


it('does not start another synchronization while registration is locked', function () {
    $lock = Cache::lock(
        "satusehat:registration:{$this->registration->id}",
        300
    );

    expect($lock->get())->toBeTrue();

    try {
        $this->encounterService->shouldNotReceive('sync');
        $this->bundleService->shouldNotReceive('sync');

        $result = $this->service->sync($this->registration);

        expect($result['status'])->toBe('in_progress');

        $this->assertDatabaseHas('registrations', [
            'id' => $this->registration->id,
            'satusehat_sync_status' => 'pending',
        ]);
    } finally {
        $lock->release();
    }
});

it('recovers a pending registration when no active lock exists', function () {
    $this->registration->update([
        'satusehat_sync_status' => 'pending',
        'satusehat_error_message' => null,
    ]);

    $this->encounterService->shouldReceive('sync')
        ->once();

    $this->bundleService->shouldReceive('sync')
        ->once()
        ->andReturn([
            'status' => 'success',
        ]);

    $result = $this->service->sync($this->registration);

    expect($result['status'])->toBe('success');

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'satusehat_sync_status' => 'success',
    ]);
});
