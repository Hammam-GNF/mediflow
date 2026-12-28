<?php

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Umum',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-000001',
        'name' => 'Pasien Pengujian',
        'gender' => 'male',
    ]);

    $doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DR-001',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-000001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $this->queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);
});

test('cashier can view queues', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.queues.index'))
        ->assertOk();
});

test('cashier can call a waiting queue', function () {
    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.call', $this->queue))
        ->assertRedirect();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'called',
    ]);
});

test('cashier cannot call a queue that is already called', function () {
    $this->queue->update([
        'status' => 'called',
    ]);

    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.call', $this->queue))
        ->assertRedirect()
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'called',
    ]);
});

test('cashier can cancel a waiting queue', function () {
    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.cancel', $this->queue))
        ->assertRedirect();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'cancelled',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->queue->registration_id,
        'status' => 'cancelled',
    ]);
});

test('cashier can cancel a called queue', function () {
    $this->queue->update([
        'status' => 'called',
    ]);

    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.cancel', $this->queue))
        ->assertRedirect();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'cancelled',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->queue->registration_id,
        'status' => 'cancelled',
    ]);
});

test('cashier cannot cancel a queue that is already in progress', function () {
    $this->queue->update([
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.cancel', $this->queue))
        ->assertRedirect()
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'in_progress',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->queue->registration_id,
        'status' => 'registered',
    ]);
});

test('cashier cannot access queue trash', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.queues.trash'))
        ->assertForbidden();
});

test('cashier cannot delete a queue', function () {
    $this->actingAs($this->cashier)
        ->delete(route('admin.queues.destroy', $this->queue))
        ->assertForbidden();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'deleted_at' => null,
    ]);
});

test('doctor cannot access queue management', function () {
    $this->actingAs($this->doctorUser)
        ->get(route('admin.queues.index'))
        ->assertForbidden();
});

test('cashier cannot call a queue when its registration is cancelled', function () {
    $this->queue->registration->update([
        'status' => 'cancelled',
    ]);

    $this->actingAs($this->cashier)
        ->patch(route('admin.queues.call', $this->queue))
        ->assertRedirect()
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'waiting',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->queue->registration_id,
        'status' => 'cancelled',
    ]);
});
