<?php

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Polyclinic;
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

    $this->otherDoctorUser = User::factory()->create();
    $this->otherDoctorUser->assignRole('doctor');

    $this->polyclinic = Polyclinic::factory()->create();

    $this->doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-ACCESS-001',
        'nik' => '3201010101010001',
        'is_active' => true,
    ]);

    $this->otherDoctor = Doctor::create([
        'user_id' => $this->otherDoctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-ACCESS-002',
        'nik' => '3201010101010002',
        'is_active' => true,
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-ACCESS-001',
        'name' => 'Access Test Patient',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-ACCESS-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->otherRegistration = Registration::create([
        'registration_number' => 'REG-ACCESS-002',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->otherDoctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->medicalRecord = MedicalRecord::create([
        'registration_id' => $this->registration->id,
        'chief_complaint' => 'Doctor One Complaint',
        'diagnosis' => 'Doctor One Diagnosis',
        'examined_at' => now(),
    ]);

    $this->otherMedicalRecord = MedicalRecord::create([
        'registration_id' => $this->otherRegistration->id,
        'chief_complaint' => 'Doctor Two Complaint',
        'diagnosis' => 'Doctor Two Diagnosis',
        'examined_at' => now(),
    ]);
});

test('doctor can view their own medical record', function () {
    $this->actingAs($this->doctorUser)
        ->get(route(
            'doctor.medical-records.show',
            $this->medicalRecord
        ))
        ->assertOk();
});

test('doctor cannot view another doctors medical record', function () {
    $this->actingAs($this->doctorUser)
        ->get(route(
            'doctor.medical-records.show',
            $this->otherMedicalRecord
        ))
        ->assertForbidden();
});

test('doctor medical record index only contains their own records', function () {
    $response = $this->actingAs($this->doctorUser)
        ->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->getJson(route('doctor.medical-records.index'));

    $response->assertOk()
        ->assertJsonFragment([
            'diagnosis' => 'Doctor One Diagnosis',
        ])
        ->assertJsonMissing([
            'diagnosis' => 'Doctor Two Diagnosis',
        ]);
});

test('admin can access medical record report', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records'))
        ->assertOk();
});

test('cashier cannot access medical record report', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.medical-records'))
        ->assertForbidden();
});

test('doctor cannot access medical record report', function () {
    $this->actingAs($this->doctorUser)
        ->get(route('admin.reports.medical-records'))
        ->assertForbidden();
});

test('cashier cannot download medical record report pdf', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.medical-records.pdf'))
        ->assertForbidden();
});

test('doctor medical records can search MRN patient name and diagnosis through datatables ajax', function () {
    $searchCases = [
        'mrn' => 'RM-ACCESS-001',
        'patient_name' => 'Access Test Patient',
        'diagnosis' => 'Doctor One Diagnosis',
    ];

    foreach ($searchCases as $columnName => $keyword) {
        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
            ['data' => 'mrn', 'name' => 'mrn', 'searchable' => 'true'],
            ['data' => 'patient_name', 'name' => 'patient_name', 'searchable' => 'true'],
            ['data' => 'diagnosis', 'name' => 'diagnosis', 'searchable' => 'true'],
            ['data' => 'examined_at', 'name' => 'examined_at', 'searchable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
        ];

        foreach ($columns as &$column) {
            $column['search'] = [
                'value' => $column['data'] === $columnName ? $keyword : '',
                'regex' => 'false',
            ];
        }
        unset($column);

        $response = $this->actingAs($this->doctorUser)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('doctor.medical-records.index', [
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
            ->assertJsonPath('data.0.diagnosis', 'Doctor One Diagnosis')
            ->assertJsonMissing([
                'diagnosis' => 'Doctor Two Diagnosis',
            ]);
    }
});
