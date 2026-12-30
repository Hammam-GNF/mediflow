<?php

use App\Models\Doctor;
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

    $this->polyclinic = Polyclinic::create([
        'name' => 'Poli Umum',
    ]);

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $this->doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $this->polyclinic->id,
        'doctor_code' => 'DR-REPORT-001',
    ]);

    $this->patient = Patient::create([
        'medical_record_number' => 'RM-REPORT-001',
        'name' => 'Pasien Laporan',
        'gender' => 'male',
    ]);

    $this->registration = Registration::create([
        'registration_number' => 'REG-REPORT-001',
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'polyclinic_id' => $this->polyclinic->id,
        'registration_date' => '2026-12-29',
        'status' => 'registered',
    ]);
});

test('admin can view registration report', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.registrations'))
        ->assertOk()
        ->assertSee('Pasien Laporan')
        ->assertSee('REG-REPORT-001');
});

test('cashier can view registration report', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.registrations'))
        ->assertOk()
        ->assertSee('Pasien Laporan');
});

test('registration report filters by doctor and date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.registrations', [
            'start_date' => '2026-12-29',
            'end_date' => '2026-12-29',
            'doctor_id' => $this->doctor->id,
            'polyclinic_id' => $this->polyclinic->id,
        ]))
        ->assertOk()
        ->assertSee('REG-REPORT-001')
        ->assertSee('Pasien Laporan');
});

test('registration report rejects invalid date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.registrations', [
            'start_date' => '2026-12-30',
            'end_date' => '2026-12-29',
        ]))
        ->assertSessionHasErrors('end_date');
});

test('admin can download registration report PDF', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.registrations.pdf.download'))
        ->assertDownload('registration-report.pdf');
});

test('registration report PDF accepts the same filters', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.registrations.pdf.download', [
            'start_date' => '2026-12-29',
            'end_date' => '2026-12-29',
            'doctor_id' => $this->doctor->id,
            'polyclinic_id' => $this->polyclinic->id,
        ]))
        ->assertDownload('registration-report.pdf');
});
