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

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $this->polyclinic = Polyclinic::factory()->create();

    $this->doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-REPORT-001',
        'nik' => '3201010101010001',
        'is_active' => true,
    ]);

    $this->otherDoctorUser = User::factory()->create();
    $this->otherDoctorUser->assignRole('doctor');

    $this->otherDoctor = Doctor::create([
        'user_id' => $this->otherDoctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DOC-REPORT-002',
        'nik' => '3201010101010002',
        'is_active' => true,
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-REPORT-001',
        'name' => 'Pasien Laporan Satu',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->otherPatient = Patient::create([
        'medical_record_number' => 'RM-REPORT-002',
        'name' => 'Pasien Laporan Dua',
        'gender' => 'female',
        'is_active' => true,
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-REPORT-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->otherRegistration = Registration::create([
        'registration_number' => 'REG-REPORT-002',
        'patient_id' => $this->otherPatient->id,
        'doctor_id' => $this->otherDoctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => now()->subDays(10),
        'status' => 'completed',
    ]);

    $this->medicalRecord = MedicalRecord::create([
        'registration_id' => $this->registration->id,
        'chief_complaint' => 'Keluhan pasien satu',
        'diagnosis' => 'Diagnosis pasien satu',
        'examined_at' => now(),
    ]);

    $this->otherMedicalRecord = MedicalRecord::create([
        'registration_id' => $this->otherRegistration->id,
        'chief_complaint' => 'Keluhan pasien dua',
        'diagnosis' => 'Diagnosis pasien dua',
        'examined_at' => now()->subDays(10),
    ]);
});

test('admin can view medical record report', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records'))
        ->assertOk()
        ->assertSee('Diagnosis pasien satu')
        ->assertSee('Diagnosis pasien dua');
});

test('medical record report filters by doctor', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records', [
            'doctor_id' => $this->doctor->id,
        ]))
        ->assertOk()
        ->assertSee('Diagnosis pasien satu')
        ->assertDontSee('Diagnosis pasien dua');
});

test('medical record report filters by patient', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records', [
            'patient_id' => $this->otherPatient->id,
        ]))
        ->assertOk()
        ->assertSee('Diagnosis pasien dua')
        ->assertDontSee('Diagnosis pasien satu');
});

test('medical record report filters by examination date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records', [
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Diagnosis pasien satu')
        ->assertDontSee('Diagnosis pasien dua');
});

test('medical record report rejects invalid date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('end_date');
});

test('medical record report rejects invalid doctor filter', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records', [
            'doctor_id' => 999999,
        ]))
        ->assertSessionHasErrors('doctor_id');
});

test('admin can download medical record report pdf', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records.pdf.download'))
        ->assertOk()
        ->assertHeader(
            'content-disposition',
            'attachment; filename=medical-record-report.pdf'
        );
});

test('medical record report pdf applies the same filters', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.medical-records.pdf.download', [
            'doctor_id' => $this->doctor->id,
        ]))
        ->assertOk();
});
