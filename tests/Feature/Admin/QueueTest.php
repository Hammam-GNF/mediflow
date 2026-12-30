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

test('queue trash route is not registered', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.queues.trash'))
        ->toBeFalse();
});


test('queue delete route is not registered', function () {
    expect(\Illuminate\Support\Facades\Route::has('admin.queues.destroy'))
        ->toBeFalse();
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

test('queue management can search related columns through datatables ajax', function () {
    $otherPolyclinic = Polyclinic::create([
        'name' => 'Poli Gigi',
    ]);

    $otherPatient = Patient::create([
        'medical_record_number' => 'RM-000002',
        'name' => 'Pasien Lain',
        'gender' => 'female',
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

    $otherRegistration = Registration::create([
        'registration_number' => 'REG-000002',
        'patient_id' => $otherPatient->id,
        'doctor_id' => $otherDoctor->id,
        'polyclinic_id' => $otherPolyclinic->id,
        'registration_date' => now(),
        'status' => 'registered',
    ]);

    Queue::create([
        'registration_id' => $otherRegistration->id,
        'queue_number' => 'Q'.today()->format('Ymd').'-002',
        'queue_date' => now()->addMinute(),
        'status' => 'waiting',
    ]);

    $searchCases = [
        'patient_name' => 'Pasien Pengujian',
        'doctor_name' => $this->doctorUser->name,
        'polyclinic_name' => 'Poli Umum',
    ];

    foreach ($searchCases as $columnName => $keyword) {
        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
            ['data' => 'queue_number', 'name' => 'queue_number', 'searchable' => 'true'],
            ['data' => 'patient_name', 'name' => 'patient_name', 'searchable' => 'true'],
            ['data' => 'doctor_name', 'name' => 'doctor_name', 'searchable' => 'true'],
            ['data' => 'polyclinic_name', 'name' => 'polyclinic_name', 'searchable' => 'true'],
            ['data' => 'queue_date', 'name' => 'queue_date', 'searchable' => 'true'],
            ['data' => 'status', 'name' => 'status', 'searchable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
        ];

        foreach ($columns as $index => &$column) {
            $column['search'] = [
                'value' => $column['data'] === $columnName ? $keyword : '',
                'regex' => 'false',
            ];
        }
        unset($column);

        $response = $this->actingAs($this->cashier)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('admin.queues.index', [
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
            ->assertJsonPath('data.0.queue_number', 'Q'.today()->format('Ymd').'-001');
    }
});
