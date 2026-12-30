<?php

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Registration\RegistrationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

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

test('registration and queue numbers use independent sequences', function () {
    Carbon::setTestNow('2026-12-28 09:00:00');

    try {
        $service = app(RegistrationService::class);

        $first = $service->create([
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ], $this->admin);

        $second = $service->create([
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ], $this->admin);

        $this->assertSame('REG-000001', $first->registration_number);
        $this->assertSame('REG-000002', $second->registration_number);

        $this->assertSame(
            'Q20261228-001',
            $first->queue->queue_number
        );

        $this->assertSame(
            'Q20261228-002',
            $second->queue->queue_number
        );

        Carbon::setTestNow('2026-12-29 09:00:00');

        $third = $service->create([
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
        ], $this->admin);

        $this->assertSame('REG-000003', $third->registration_number);

        $this->assertSame(
            'Q20261229-001',
            $third->queue->queue_number
        );
    } finally {
        Carbon::setTestNow();
    }
});

test('registration and queue sequences are rolled back when queue creation fails', function () {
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
    $this->assertDatabaseCount('number_sequences', 0);
});

test('admin can open registration form and preview next registration number', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.registrations.create'))
        ->assertOk()
        ->assertSee('REG-000001');
});

test('admin can edit a registration with a waiting queue', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-101',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertOk();
});

test('admin cannot edit registration after queue leaves waiting status', function () {
    foreach (['called', 'in_progress', 'done', 'cancelled'] as $status) {
        $registration = Registration::create([
            'registration_number' => 'REG-EDIT-'.strtoupper($status),
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'polyclinic_id' => $this->polyclinic->id,
            'registration_date' => now(),
            'status' => $status === 'cancelled' ? 'cancelled' : (
                $status === 'done' ? 'completed' : 'registered'
            ),
        ]);

        $queue = Queue::create([
            'registration_id' => $registration->id,
            'queue_number' => 'Q'.today()->format('Ymd').'-'.match ($status) {
                'called' => '102',
                'in_progress' => '103',
                'done' => '104',
                'cancelled' => '105',
            },
            'queue_date' => now(),
            'status' => $status,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.registrations.edit', $registration))
            ->assertForbidden();
    }
});

test('admin cannot edit registration without an active queue', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-QUEUE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-106',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $queue->delete();

    $this->actingAs($this->admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertForbidden();
});

test('admin cannot edit registration with a medical record', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-MR-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-107',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $record = MedicalRecord::create([
        'registration_id' => $registration->id,
        'chief_complaint' => 'Keluhan sebelumnya',
        'diagnosis' => 'Diagnosis sebelumnya',
        'examined_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertForbidden();

    $this->assertDatabaseHas('medical_records', [
        'id' => $record->id,
        'registration_id' => $registration->id,
    ]);
});

test('admin cannot edit registration with a soft deleted invoice', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-INV-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-108',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $invoice = Invoice::create([
        'invoice_number' => 'INV-EDIT-001',
        'registration_id' => $registration->id,
        'total_amount' => 50000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $invoice->delete();

    $this->actingAs($this->admin)
        ->get(route('admin.registrations.edit', $registration))
        ->assertForbidden();
});

test('admin cannot update registration after queue has been called', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-UPDATE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
        'complaint' => 'Keluhan awal',
    ]);

    Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-109',
        'queue_date' => now(),
        'status' => 'called',
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.registrations.update', $registration), [
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'complaint' => 'Keluhan diubah',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'complaint' => 'Keluhan awal',
    ]);
});

test('cashier cannot edit a registration with a waiting queue', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    $registration = Registration::create([
        'registration_number' => 'REG-EDIT-CASHIER-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-110',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $this->actingAs($cashier)
        ->get(route('admin.registrations.edit', $registration))
        ->assertForbidden();
});


test('admin soft deletes registration and its queue together', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-DELETE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2D-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.destroy', $registration))
        ->assertRedirect(route('admin.registrations.index'));

    $this->assertSoftDeleted('registrations', [
        'id' => $registration->id,
    ]);

    $this->assertSoftDeleted('queues', [
        'id' => $queue->id,
    ]);
});

test('admin can restore registration and its queue together', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-RESTORE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2D-002',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $registration->delete();
    $queue->delete();

    $this->actingAs($this->admin)
        ->put(route('admin.registrations.restore', $registration->id))
        ->assertRedirect();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'deleted_at' => null,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'deleted_at' => null,
    ]);
});

test('admin cannot delete registration when queue is not waiting', function () {
    foreach (['called', 'in_progress', 'done', 'cancelled'] as $index => $status) {
        $registration = Registration::create([
            'registration_number' => 'REG-P2D-STATE-'.$index,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'polyclinic_id' => $this->polyclinic->id,
            'registration_date' => now(),
            'status' => 'registered',
        ]);

        $queue = Queue::create([
            'registration_id' => $registration->id,
            'queue_number' => 'Q'.today()->format('Ymd').'-P2DS-'.$index,
            'queue_date' => now(),
            'status' => $status,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.registrations.destroy', $registration))
            ->assertForbidden();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'deleted_at' => null,
        ]);

        $this->assertDatabaseHas('queues', [
            'id' => $queue->id,
            'deleted_at' => null,
        ]);
    }
});

test('admin cannot delete registration with a medical record', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-MR-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DMR-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $record = MedicalRecord::create([
        'registration_id' => $registration->id,
        'chief_complaint' => 'Previous complaint',
        'diagnosis' => 'Previous diagnosis',
        'examined_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.destroy', $registration))
        ->assertForbidden();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'deleted_at' => null,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'deleted_at' => null,
    ]);

    $this->assertDatabaseHas('medical_records', [
        'id' => $record->id,
        'registration_id' => $registration->id,
    ]);
});

test('admin cannot delete registration with a soft deleted invoice', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-INV-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DINV-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $invoice = Invoice::create([
        'invoice_number' => 'INV-P2D-001',
        'registration_id' => $registration->id,
        'total_amount' => 50000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $invoice->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.destroy', $registration))
        ->assertForbidden();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'deleted_at' => null,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'deleted_at' => null,
    ]);
});

test('admin can permanently delete registration and queue without history', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-FORCE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DF-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $registration->delete();
    $queue->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.force-delete', $registration->id))
        ->assertRedirect();

    $this->assertDatabaseMissing('registrations', [
        'id' => $registration->id,
    ]);

    $this->assertDatabaseMissing('queues', [
        'id' => $queue->id,
    ]);
});

test('admin cannot permanently delete registration with medical history', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-FORCE-MR-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DFMR-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $record = MedicalRecord::create([
        'registration_id' => $registration->id,
        'chief_complaint' => 'Previous complaint',
        'diagnosis' => 'Previous diagnosis',
        'examined_at' => now(),
    ]);

    $registration->delete();
    $queue->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.force-delete', $registration->id))
        ->assertForbidden();

    $this->assertSoftDeleted('registrations', [
        'id' => $registration->id,
    ]);

    $this->assertSoftDeleted('queues', [
        'id' => $queue->id,
    ]);

    $this->assertDatabaseHas('medical_records', [
        'id' => $record->id,
        'registration_id' => $registration->id,
    ]);
});

test('cashier cannot delete registration', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    $registration = Registration::create([
        'registration_number' => 'REG-P2D-CASHIER-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DC-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $this->actingAs($cashier)
        ->delete(route('admin.registrations.destroy', $registration))
        ->assertForbidden();

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'deleted_at' => null,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'deleted_at' => null,
    ]);
});

test('queue cannot be deleted restored or permanently deleted independently', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.queues.destroy'))
        ->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('admin.queues.restore'))
        ->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('admin.queues.force-delete'))
        ->toBeFalse();
});

test('admin cannot permanently delete registration with soft deleted invoice history', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-FORCE-INV-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DFINV-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $invoice = Invoice::create([
        'invoice_number' => 'INV-P2D-FORCE-001',
        'registration_id' => $registration->id,
        'total_amount' => 50000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $registration->delete();
    $queue->delete();
    $invoice->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.registrations.force-delete', $registration->id))
        ->assertForbidden();

    $this->assertSoftDeleted('registrations', [
        'id' => $registration->id,
    ]);

    $this->assertSoftDeleted('queues', [
        'id' => $queue->id,
    ]);

    $this->assertSoftDeleted('invoices', [
        'id' => $invoice->id,
    ]);
});

test('admin cannot restore registration when its queue is not trashed', function () {
    $registration = Registration::create([
        'registration_number' => 'REG-P2D-RESTORE-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $queue = Queue::create([
        'registration_id' => $registration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-P2DRST-001',
        'queue_date' => now(),
        'status' => 'waiting',
    ]);

    $registration->delete();

    $this->actingAs($this->admin)
        ->put(route('admin.registrations.restore', $registration->id))
        ->assertRedirect()
        ->assertSessionHasErrors('registration');

    $this->assertSoftDeleted('registrations', [
        'id' => $registration->id,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'deleted_at' => null,
    ]);
});

test('registration management can search related columns through datatables ajax', function () {
    $otherPatient = Patient::create([
        'medical_record_number' => 'RM-000002',
        'name' => 'Pasien Lain',
        'gender' => 'female',
    ]);

    $otherPolyclinic = Polyclinic::create([
        'name' => 'Poli Gigi',
    ]);

    $otherDoctorUser = User::factory()->create([
        'name' => 'Dokter Lain',
    ]);
    $otherDoctorUser->assignRole('doctor');

    $otherDoctor = Doctor::create([
        'user_id' => $otherDoctorUser->id,
        'polyclinic_id' => $otherPolyclinic->id,
        'doctor_code' => 'DR-002',
    ]);

    Registration::create([
        'registration_number' => 'REG-TEST-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    Registration::create([
        'registration_number' => 'REG-TEST-002',
        'patient_id' => $otherPatient->id,
        'doctor_id' => $otherDoctor->id,
        'polyclinic_id' => $otherPolyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $searchCases = [
        'patient_name' => 'Pasien Pengujian',
        'doctor_name' => $this->doctorUser->name,
        'polyclinic_name' => 'Poli Umum',
    ];

    foreach ($searchCases as $columnName => $keyword) {
        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
            ['data' => 'registration_number', 'name' => 'registration_number', 'searchable' => 'true'],
            ['data' => 'patient_name', 'name' => 'patient_name', 'searchable' => 'true'],
            ['data' => 'doctor_name', 'name' => 'doctor_name', 'searchable' => 'true'],
            ['data' => 'polyclinic_name', 'name' => 'polyclinic_name', 'searchable' => 'true'],
            ['data' => 'registration_date', 'name' => 'registration_date', 'searchable' => 'true'],
            ['data' => 'status', 'name' => 'status', 'searchable' => 'true'],
            ['data' => 'satusehat_sync_status', 'name' => 'satusehat_sync_status', 'searchable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
        ];

        foreach ($columns as $index => &$column) {
            $column['search'] = [
                'value' => $column['data'] === $columnName ? $keyword : '',
                'regex' => 'false',
            ];
        }
        unset($column);

        $response = $this->actingAs($this->admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('admin.registrations.index', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => [
                    'value' => '',
                    'regex' => 'false',
                ],
                'columns' => $columns,
            ]));

        $response->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.registration_number', 'REG-TEST-001');
    }
});
