<?php

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Satusehat\SatusehatRetryService;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Umum',
    ]);

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DR-SAT-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-SAT-0001',
        'name' => 'Pasien Rahasia Pengujian',
        'gender' => 'male',
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-SAT-0001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'complaint' => 'Informasi medis rahasia pengujian',
        'status' => 'registered',
        'satusehat_sync_status' => 'failed',
    ]);
});

function assertSatusehatRetryActivity(
    Registration $registration,
    User $admin,
    string $event
): Activity {
    $activity = Activity::query()
        ->where('subject_type', Registration::class)
        ->where('subject_id', $registration->id)
        ->where('causer_id', $admin->id)
        ->where('event', $event)
        ->latest('id')
        ->firstOrFail();

    expect($activity->description)
        ->not->toContain('Pasien Rahasia Pengujian')
        ->not->toContain('Informasi medis rahasia pengujian')
        ->not->toContain($registration->registration_number);

    return $activity;
}

test('successful SATUSEHAT retry is recorded in activity log', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldReceive('retry')
            ->once()
            ->andReturn(['status' => 'success']);
    });

    $this->actingAs($this->admin)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertSessionHas('success');

    assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry'
    );

    $activity = assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry_succeeded'
    );

    expect($activity->description)
        ->toBe('SATUSEHAT synchronization completed successfully.');
});

test('already synchronized registration retry is recorded', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldReceive('retry')
            ->once()
            ->andReturn(['status' => 'already_synced']);
    });

    $this->actingAs($this->admin)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertSessionHas('success');

    assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry_already_synced'
    );
});

test('in progress SATUSEHAT retry is recorded', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldReceive('retry')
            ->once()
            ->andReturn(['status' => 'in_progress']);
    });

    $this->actingAs($this->admin)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertSessionHas('success');

    assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry_in_progress'
    );
});

test('failed SATUSEHAT retry is recorded without exposing exception details', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldReceive('retry')
            ->once()
            ->andThrow(new RuntimeException(
                'Sensitive external API response detail.'
            ));
    });

    $this->actingAs($this->admin)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertSessionHas('error');

    $activity = assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry_failed'
    );

    expect($activity->description)
        ->toBe('SATUSEHAT synchronization failed.')
        ->not->toContain('Sensitive external API response detail.');
});

test('unknown SATUSEHAT retry status is recorded as failure', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldReceive('retry')
            ->once()
            ->andReturn(['status' => 'unknown_status']);
    });

    $this->actingAs($this->admin)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertSessionHas('error');

    assertSatusehatRetryActivity(
        $this->registration,
        $this->admin,
        'satusehat_retry_failed'
    );
});

test('cashier cannot retry SATUSEHAT synchronization or create activity logs', function () {
    $this->mock(SatusehatRetryService::class, function ($mock) {
        $mock->shouldNotReceive('retry');
    });

    $this->actingAs($this->cashier)
        ->post(route('admin.registrations.retry-satusehat', $this->registration))
        ->assertForbidden();

    expect(
        Activity::query()
            ->where('subject_type', Registration::class)
            ->where('subject_id', $this->registration->id)
            ->count()
    )->toBe(0);
});
