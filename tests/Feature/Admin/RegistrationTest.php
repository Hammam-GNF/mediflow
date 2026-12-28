<?php

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Registration\RegistrationService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $this->polyclinic = Polyclinic::create([
        'name' => 'Poli Umum',
    ]);

    $this->doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DR-001',
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-000001',
        'name' => 'Pasien Pengujian',
        'gender' => 'male',
    ]);
});

test('admin can create a registration with a queue', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.registrations.store'), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'complaint' => 'Demam',
        ]);

    $response->assertRedirect(
        route('admin.registrations.index')
    );

    $this->assertDatabaseCount('registrations', 1);
    $this->assertDatabaseCount('queues', 1);

    $registration = Registration::firstOrFail();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_number' => 'REG-000001',
        'complaint' => 'Demam',
        'status' => 'registered',
    ]);

    $this->assertDatabaseHas('queues', [
        'registration_id' => $registration->id,
        'queue_number' => 'Q' . today()->format('Ymd') . '-001',
        'status' => 'waiting',
    ]);
});

test('registration requires a valid patient and doctor', function () {
    $response = $this->actingAs($this->admin)
        ->from(route('admin.registrations.create'))
        ->post(route('admin.registrations.store'), [
            'patient_id' => 999999,
            'doctor_id' => 999999,
        ]);

    $response->assertSessionHasErrors([
        'patient_id',
        'doctor_id',
    ]);

    $this->assertDatabaseCount('registrations', 0);
    $this->assertDatabaseCount('queues', 0);
});

test('doctor cannot create a registration', function () {
    $response = $this->actingAs($this->doctorUser)
        ->post(route('admin.registrations.store'), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ]);

    $response->assertForbidden();

    $this->assertDatabaseCount('registrations', 0);
    $this->assertDatabaseCount('queues', 0);
});

test('cashier can create a registration with a queue', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    $response = $this->actingAs($cashier)
        ->post(route('admin.registrations.store'), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'complaint' => 'Demam',
        ]);

    $response->assertRedirect(
        route('admin.registrations.index')
    );

    $this->assertDatabaseCount('registrations', 1);
    $this->assertDatabaseCount('queues', 1);

    $this->assertDatabaseHas('registrations', [
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'status' => 'registered',
    ]);

    $this->assertDatabaseHas('queues', [
        'status' => 'waiting',
    ]);
});

test('registration is rolled back when queue creation fails', function () {
    Queue::creating(function () {
        throw new RuntimeException('Simulated queue creation failure.');
    });

    $service = app(RegistrationService::class);

    try {
        $service->create([
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ], $this->admin);

        $this->fail('Queue creation should have failed.');
    } catch (RuntimeException $exception) {
        $this->assertSame(
            'Simulated queue creation failure.',
            $exception->getMessage()
        );
    }

    $this->assertDatabaseCount('registrations', 0);
    $this->assertDatabaseCount('queues', 0);
});

test('cashier can view registrations but cannot access registration trash', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    $this->actingAs($cashier)
        ->get(route('admin.registrations.index'))
        ->assertOk();

    $this->actingAs($cashier)
        ->get(route('admin.registrations.trash'))
        ->assertForbidden();
});

test('admin cannot create registration when registration is disabled', function () {
    Setting::create([
        'key' => 'registration_enabled',
        'value' => '0',
    ]);

    $response = $this->actingAs($this->admin)
        ->from(route('admin.registrations.create'))
        ->post(route('admin.registrations.store'), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'complaint' => 'Demam',
        ]);

    $response->assertSessionHasErrors('registration');

    $this->assertDatabaseCount('registrations', 0);
    $this->assertDatabaseCount('queues', 0);
});

test('cashier cannot create registration when registration is disabled', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    Setting::create([
        'key' => 'registration_enabled',
        'value' => '0',
    ]);

    $response = $this->actingAs($cashier)
        ->from(route('admin.registrations.create'))
        ->post(route('admin.registrations.store'), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'complaint' => 'Demam',
        ]);

    $response->assertSessionHasErrors('registration');

    $this->assertDatabaseCount('registrations', 0);
    $this->assertDatabaseCount('queues', 0);
});
