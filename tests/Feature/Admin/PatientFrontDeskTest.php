<?php

use App\Models\Patient;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->doctor = User::factory()->create();
    $this->doctor->assignRole('doctor');

    $this->patientData = [
        'name' => 'Pasien Front Desk',
        'nik' => '3301010101010001',
        'gender' => 'male',
        'birth_date' => '2000-01-01',
        'phone' => '081234567890',
        'address' => 'Alamat Pengujian',
    ];
});

test('admin can create patient through front desk', function () {
    $this->actingAs($this->admin)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertCreated()
        ->assertJsonPath('data.medical_record_number', 'MRN-000001');

    $this->assertDatabaseHas('patients', [
        'medical_record_number' => 'MRN-000001',
        'nik' => '3301010101010001',
        'is_active' => true,
    ]);
});

test('front desk patient creation masks nik in response', function () {
    $this->actingAs($this->cashier)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertCreated()
        ->assertJsonPath(
            'data.nik',
            '************0001'
        )
        ->assertJsonMissing([
            'nik' => '3301010101010001',
        ]);

    $this->assertDatabaseHas('patients', [
        'medical_record_number' => 'MRN-000001',
        'nik' => '3301010101010001',
    ]);
});

test('cashier can create patient through front desk', function () {
    $this->actingAs($this->cashier)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertCreated();

    $this->assertDatabaseHas('patients', [
        'nik' => '3301010101010001',
    ]);
});

test('doctor cannot create patient through front desk', function () {
    $this->actingAs($this->doctor)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertForbidden();

    $this->assertDatabaseMissing('patients', [
        'nik' => '3301010101010001',
    ]);
});

test('front desk search is available to cashier', function () {
    Patient::create([
        'medical_record_number' => 'MRN-000001',
        'name' => 'Pasien Pencarian',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->actingAs($this->cashier)
        ->getJson(route('admin.registrations.patient-search', [
            'search' => 'Pasien',
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('doctor cannot search patients through front desk', function () {
    $this->actingAs($this->doctor)
        ->getJson(route('admin.registrations.patient-search', [
            'search' => 'Pasien',
        ]))
        ->assertForbidden();
});

test('front desk search does not return inactive or trashed patients', function () {
    Patient::create([
        'medical_record_number' => 'MRN-000001',
        'name' => 'Pasien Aktif',
        'gender' => 'male',
        'is_active' => true,
    ]);

    Patient::create([
        'medical_record_number' => 'MRN-000002',
        'name' => 'Pasien Nonaktif',
        'gender' => 'male',
        'is_active' => false,
    ]);

    $trashedPatient = Patient::create([
        'medical_record_number' => 'MRN-000003',
        'name' => 'Pasien Terhapus',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $trashedPatient->delete();

    $this->actingAs($this->cashier)
        ->getJson(route('admin.registrations.patient-search', [
            'search' => 'Pasien',
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Pasien Aktif');
});

test('front desk patient creation validates required fields', function () {
    $this->actingAs($this->cashier)
        ->postJson(
            route('admin.registrations.patients.store'),
            []
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name',
            'gender',
        ]);

    $this->assertDatabaseCount('patients', 0);
});

test('front desk patient creation rejects duplicate nik', function () {
    Patient::create([
        'medical_record_number' => 'MRN-000001',
        'name' => 'Pasien Lama',
        'nik' => '3301010101010001',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->actingAs($this->cashier)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nik');

    $this->assertDatabaseCount('patients', 1);
});

test('front desk search masks patient nik', function () {
    Patient::create([
        'medical_record_number' => 'MRN-000001',
        'name' => 'Pasien Pencarian',
        'nik' => '3301010101010001',
        'gender' => 'male',
        'is_active' => true,
    ]);

    $this->actingAs($this->cashier)
        ->getJson(route('admin.registrations.patient-search', [
            'search' => 'Pasien',
        ]))
        ->assertOk()
        ->assertJsonPath(
            'data.0.nik',
            '************0001'
        )
        ->assertJsonMissing([
            'nik' => '3301010101010001',
        ]);
});

test('cashier can create front desk patient when registration is disabled', function () {
    Setting::create([
        'key' => 'registration_enabled',
        'value' => '0',
    ]);

    $this->actingAs($this->cashier)
        ->postJson(
            route('admin.registrations.patients.store'),
            $this->patientData
        )
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pasien Front Desk');

    $this->assertDatabaseHas('patients', [
        'nik' => '3301010101010001',
        'is_active' => true,
    ]);

    $this->assertDatabaseCount('registrations', 0);
});

test('front desk search rejects terms shorter than two characters', function () {
    $this->actingAs($this->cashier)
        ->getJson(route('admin.registrations.patient-search', [
            'search' => 'A',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('search');
});

test('front desk search rejects empty or whitespace-only terms', function () {
    foreach (['', '   '] as $search) {
        $this->actingAs($this->cashier)
            ->getJson(route('admin.registrations.patient-search', [
                'search' => $search,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }
});
