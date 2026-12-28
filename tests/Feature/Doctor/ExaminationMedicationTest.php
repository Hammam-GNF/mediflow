<?php

use App\Models\Doctor;
use App\Models\Icd10Code;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use App\Services\Medication\MedicationService;
use App\Services\Satusehat\SatusehatBundleService;
use App\Services\Satusehat\SatusehatEncounterService;
use Database\Seeders\RolePermissionSeeder;
use Mockery\MockInterface;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->mock(
        SatusehatEncounterService::class,
        function (MockInterface $mock) {
            $mock->shouldReceive('sync')
                ->andReturnNull();
        }
    );

    $this->mock(
        SatusehatBundleService::class,
        function (MockInterface $mock) {
            $mock->shouldReceive('sync')
                ->andReturn([]);
        }
    );

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $this->polyclinic = Polyclinic::factory()->create();

    $this->doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-TEST-001',
        'nik' => '3201010101010001',
        'is_active' => true,
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-TEST-001',
        'name' => 'Test Patient',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-TEST-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    $this->queue = Queue::create([
        'registration_id' => $this->registration->id,
        'queue_number' => 'QUEUE-TEST-001',
        'queue_date' => now(),
        'status' => 'in_progress',
    ]);

    $this->icd10 = Icd10Code::create([
        'code' => 'R50.9',
        'name' => 'Fever, unspecified',
        'is_active' => true,
    ]);

    $this->medication = app(MedicationService::class)->create(
        [
            'name' => 'Paracetamol',
            'unit' => 'Tablet',
            'price' => 5000,
            'is_active' => true,
        ],
        10,
        $this->doctorUser->id
    );

    $this->payload = [
        'chief_complaint' => 'Fever',
        'diagnosis' => 'Fever',
        'primary_icd10_id' => $this->icd10->id,
        'medications' => [
            [
                'medication_id' => $this->medication->id,
                'quantity' => 3,
                'dosage' => '1 tablet',
                'frequency' => '3 times daily',
                'duration' => '1 day',
                'notes' => null,
            ],
        ],
    ];
});

it('saves the examination prescription stock movement and invoice', function () {
    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertRedirect(route('doctor.examinations.index'))
        ->assertSessionHasNoErrors();

    $record = MedicalRecord::where(
        'registration_id',
        $this->registration->id
    )->firstOrFail();

    $prescription = Prescription::where(
        'medical_record_id',
        $record->id
    )->firstOrFail();

    $invoice = Invoice::where(
        'registration_id',
        $this->registration->id
    )->firstOrFail();

    $this->assertDatabaseHas('medical_record_icd10_codes', [
        'medical_record_id' => $record->id,
        'icd10_code_id' => $this->icd10->id,
        'diagnosis_type' => 'primary',
    ]);

    $this->assertDatabaseHas('prescription_items', [
        'prescription_id' => $prescription->id,
        'medication_id' => $this->medication->id,
        'quantity' => 3,
        'dosage' => '1 tablet',
        'frequency' => '3 times daily',
        'duration' => '1 day',
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 7,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $this->medication->id,
        'type' => 'out',
        'quantity' => 3,
        'notes' => 'Prescription #' . $prescription->id,
        'user_id' => $this->doctorUser->id,
    ]);

    $this->assertDatabaseHas('invoice_items', [
        'invoice_id' => $invoice->id,
        'item_name' => 'Doctor Consultation',
        'quantity' => 1,
        'unit_price' => 50000,
        'subtotal' => 50000,
    ]);

    $this->assertDatabaseHas('invoice_items', [
        'invoice_id' => $invoice->id,
        'item_name' => 'Paracetamol',
        'quantity' => 3,
        'unit_price' => 5000,
        'subtotal' => 15000,
    ]);

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->id,
        'total_amount' => 65000,
        'status' => 'unpaid',
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'done',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'status' => 'completed',
    ]);
});

it('allows a prescription to consume the exact available stock', function () {
    $this->payload['medications'][0]['quantity'] = 10;

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 0,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $this->medication->id,
        'type' => 'out',
        'quantity' => 10,
    ]);
});

it('rejects a prescription when stock is insufficient', function () {
    $this->payload['medications'][0]['quantity'] = 11;

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('medications');

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescriptions', 0);
    $this->assertDatabaseCount('prescription_items', 0);
    $this->assertDatabaseCount('invoices', 0);
    $this->assertDatabaseCount('invoice_items', 0);

    $this->assertDatabaseMissing('stock_movements', [
        'medication_id' => $this->medication->id,
        'type' => 'out',
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'in_progress',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'status' => 'registered',
    ]);
});

it('rejects examination when queue is not in progress', function () {
    $this->queue->update([
        'status' => 'called',
    ]);

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescriptions', 0);
    $this->assertDatabaseCount('invoices', 0);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'called',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'status' => 'registered',
    ]);
});

it('rejects examination when queue is already done', function () {
    $this->queue->update([
        'status' => 'done',
    ]);

    $this->registration->update([
        'status' => 'completed',
    ]);

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescriptions', 0);
    $this->assertDatabaseCount('invoices', 0);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);
});

it('rejects examination when a soft deleted medical record already exists', function () {
    $record = MedicalRecord::create([
        'registration_id' => $this->registration->id,
        'chief_complaint' => 'Previous complaint',
        'diagnosis' => 'Previous diagnosis',
        'examined_at' => now(),
    ]);

    $record->delete();

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseCount('medical_records', 1);
    $this->assertSoftDeleted('medical_records', [
        'id' => $record->id,
    ]);

    $this->assertDatabaseCount('invoices', 0);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);
});

it('rejects examination when a soft deleted invoice already exists', function () {
    $invoice = Invoice::create([
        'invoice_number' => 'INV-EXISTING-001',
        'registration_id' => $this->registration->id,
        'total_amount' => 50000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $invoice->delete();

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('invoices', 1);

    $this->assertSoftDeleted('invoices', [
        'id' => $invoice->id,
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);
});

it('rejects inactive medication', function () {
    $this->medication->update([
        'is_active' => false,
    ]);

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('medications.0.medication_id');

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescription_items', 0);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);
});

it('rejects duplicate medication items', function () {
    $this->payload['medications'][] =
        $this->payload['medications'][0];

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors([
            'medications.0.medication_id',
            'medications.1.medication_id',
        ]);

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescription_items', 0);
});

it('rejects zero medication quantity', function () {
    $this->payload['medications'][0]['quantity'] = 0;

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('medications.0.quantity');

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescription_items', 0);
});

it('rolls back all medication changes when a later item has insufficient stock', function () {
    $secondMedication = app(MedicationService::class)->create(
        [
            'name' => 'Amoxicillin',
            'unit' => 'Capsule',
            'price' => 8000,
            'is_active' => true,
        ],
        2,
        $this->doctorUser->id
    );

    $this->payload['medications'][] = [
        'medication_id' => $secondMedication->id,
        'quantity' => 5,
        'dosage' => '1 capsule',
        'frequency' => '3 times daily',
        'duration' => '2 days',
        'notes' => null,
    ];

    $this->actingAs($this->doctorUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertSessionHasErrors('medications');

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $secondMedication->id,
        'current_stock' => 2,
    ]);

    $this->assertDatabaseMissing('stock_movements', [
        'medication_id' => $this->medication->id,
        'type' => 'out',
    ]);

    $this->assertDatabaseMissing('stock_movements', [
        'medication_id' => $secondMedication->id,
        'type' => 'out',
    ]);

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('medical_record_icd10_codes', 0);
    $this->assertDatabaseCount('prescriptions', 0);
    $this->assertDatabaseCount('prescription_items', 0);
    $this->assertDatabaseCount('invoices', 0);
    $this->assertDatabaseCount('invoice_items', 0);

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'in_progress',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'status' => 'registered',
    ]);
});

it('prevents another doctor from submitting the examination', function () {
    $otherUser = User::factory()->create();
    $otherUser->assignRole('doctor');

    Doctor::create([
        'user_id' => $otherUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-TEST-002',
        'nik' => '3201010101010002',
        'is_active' => true,
    ]);

    $this->actingAs($otherUser)
        ->post(
            route('doctor.examinations.store', $this->queue),
            $this->payload
        )
        ->assertForbidden();

    $this->assertDatabaseCount('medical_records', 0);
    $this->assertDatabaseCount('prescriptions', 0);
    $this->assertDatabaseCount('invoices', 0);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $this->medication->id,
        'current_stock' => 10,
    ]);
});

it('allows assigned doctor to start a called queue', function () {
    $this->queue->update([
        'status' => 'called',
    ]);

    $this->actingAs($this->doctorUser)
        ->patch(route('doctor.examinations.start', $this->queue))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'in_progress',
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $this->registration->id,
        'status' => 'registered',
    ]);
});

it('rejects starting a queue that is still waiting', function () {
    $this->queue->update([
        'status' => 'waiting',
    ]);

    $this->actingAs($this->doctorUser)
        ->patch(route('doctor.examinations.start', $this->queue))
        ->assertRedirect()
        ->assertSessionHasErrors('queue');

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'waiting',
    ]);
});

it('prevents another doctor from starting the queue', function () {
    $otherUser = User::factory()->create();
    $otherUser->assignRole('doctor');

    Doctor::create([
        'user_id' => $otherUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-TEST-003',
        'nik' => '3201010101010003',
        'is_active' => true,
    ]);

    $this->queue->update([
        'status' => 'called',
    ]);

    $this->actingAs($otherUser)
        ->patch(route('doctor.examinations.start', $this->queue))
        ->assertForbidden();

    $this->assertDatabaseHas('queues', [
        'id' => $this->queue->id,
        'status' => 'called',
    ]);
});
