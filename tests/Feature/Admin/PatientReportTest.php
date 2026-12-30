<?php

use App\Models\Patient;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->activePatient = Patient::create([
        'medical_record_number' => 'RM-PATIENT-001',
        'name' => 'Pasien Aktif',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->inactivePatient = Patient::create([
        'medical_record_number' => 'RM-PATIENT-002',
        'name' => 'Pasien Tidak Aktif',
        'gender' => 'female',
        'is_active' => false,
    ]);
});

test('admin can view patient report', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients'))
        ->assertOk()
        ->assertSee('Pasien Aktif')
        ->assertSee('Pasien Tidak Aktif');
});

test('cashier can view patient report', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.patients'))
        ->assertOk()
        ->assertSee('Pasien Aktif');
});

test('patient report filters by gender', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients', [
            'gender' => 'female',
        ]))
        ->assertOk()
        ->assertSee('Pasien Tidak Aktif')
        ->assertDontSee('Pasien Aktif');
});

test('patient report filters by active status', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients', [
            'is_active' => '1',
        ]))
        ->assertOk()
        ->assertSee('Pasien Aktif')
        ->assertDontSee('Pasien Tidak Aktif');
});

test('patient report rejects invalid gender', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients', [
            'gender' => 'unknown',
        ]))
        ->assertSessionHasErrors('gender');
});

test('admin can download patient report PDF', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients.pdf.download'))
        ->assertDownload('patient-report.pdf');
});

test('patient report PDF accepts the same filters', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.patients.pdf.download', [
            'gender' => 'female',
            'is_active' => '0',
        ]))
        ->assertDownload('patient-report.pdf');
});
