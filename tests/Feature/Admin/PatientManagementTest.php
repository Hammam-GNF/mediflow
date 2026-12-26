<?php

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Satusehat\SatusehatPatientService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->patientData = function (array $overrides = []): array {
        return array_merge([
            'name' => 'Patient Testing',
            'nik' => '3301010101010001',
            'gender' => 'male',
            'birth_date' => '2000-01-01',
            'phone' => '081234567890',
            'address' => 'Alamat Testing',
            'is_active' => true,
        ], $overrides);
    };

    $this->createPatient = function (array $overrides = []): Patient {
        return Patient::create(array_merge([
            'medical_record_number' => 'MRN-'.fake()->unique()->numerify('######'),
            'name' => 'Patient Testing',
            'gender' => 'male',
            'is_active' => true,
        ], $overrides));
    };

    $this->createRegistration = function (Patient $patient): Registration {
        $polyclinic = Polyclinic::factory()->create();

        $user = User::factory()->create();
        $user->assignRole('doctor');

        $doctor = Doctor::create([
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'doctor_code' => 'DOC-'.fake()->unique()->numerify('######'),
            'is_active' => true,
        ]);

        return Registration::create([
            'registration_number' => 'REG-'.fake()->unique()->numerify('######'),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'polyclinic_id' => $polyclinic->id,
            'registration_date' => now(),
            'status' => 'registered',
        ]);
    };
});

test('admin can view patient management', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.patients.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.patients.create'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.patients.trash'))
        ->assertOk();
});

test('admin can create patients with sequential medical record numbers', function () {
    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)()
        )
        ->assertRedirect(route('admin.patients.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)([
                'name' => 'Second Patient',
                'nik' => '3301010101010002',
            ])
        )
        ->assertRedirect(route('admin.patients.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('patients', [
        'medical_record_number' => 'MRN-000001',
        'nik' => '3301010101010001',
    ]);

    $this->assertDatabaseHas('patients', [
        'medical_record_number' => 'MRN-000002',
        'nik' => '3301010101010002',
    ]);

    $this->assertDatabaseHas('patient_mrn_sequences', [
        'id' => 1,
        'last_number' => 2,
    ]);
});

test('medical record numbers are not reused after permanent deletion', function () {
    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)()
        )
        ->assertSessionHasNoErrors();

    $patient = Patient::where('nik', '3301010101010001')
        ->firstOrFail();

    $patient->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.patients.force-delete', $patient->id))
        ->assertSessionHas('success');

    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)([
                'nik' => '3301010101010002',
            ])
        )
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('patients', [
        'medical_record_number' => 'MRN-000002',
    ]);

    $this->assertDatabaseMissing('patients', [
        'medical_record_number' => 'MRN-000001',
    ]);
});

test('patient nik must be unique including trashed patients', function (
    bool $trashed
) {
    $patient = ($this->createPatient)([
        'nik' => '3301010101010001',
    ]);

    if ($trashed) {
        $patient->delete();
    }

    $this->actingAs($this->admin)
        ->from(route('admin.patients.create'))
        ->post(
            route('admin.patients.store'),
            ($this->patientData)()
        )
        ->assertSessionHasErrors('nik');

    $this->assertDatabaseCount('patients', 1);
})->with([
    'active patient' => [false],
    'trashed patient' => [true],
]);

test('multiple patients can have no nik', function () {
    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)(['nik' => null])
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(
            route('admin.patients.store'),
            ($this->patientData)(['nik' => null])
        )
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('patients', 2);

    $this->assertSame(
        2,
        Patient::whereNull('nik')->count()
    );
});

test('admin can update a patient without changing their nik', function () {
    $patient = ($this->createPatient)([
        'nik' => '3301010101010001',
    ]);

    $this->actingAs($this->admin)
        ->put(
            route('admin.patients.update', $patient),
            ($this->patientData)([
                'name' => 'Updated Patient',
            ])
        )
        ->assertRedirect(route('admin.patients.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'name' => 'Updated Patient',
        'nik' => '3301010101010001',
    ]);
});

test('admin can soft delete and restore a patient', function () {
    $patient = ($this->createPatient)();

    $this->actingAs($this->admin)
        ->delete(route('admin.patients.destroy', $patient))
        ->assertSessionHas('success');

    $this->assertSoftDeleted('patients', [
        'id' => $patient->id,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.patients.restore', $patient->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'deleted_at' => null,
    ]);
});

test('admin can permanently delete an unreferenced patient', function () {
    $patient = ($this->createPatient)();

    $patient->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.patients.force-delete', $patient->id))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('patients', [
        'id' => $patient->id,
    ]);
});

test('a patient with registration history cannot be permanently deleted', function (
    bool $trashed
) {
    $patient = ($this->createPatient)();

    $registration = ($this->createRegistration)($patient);

    if ($trashed) {
        $registration->delete();
    }

    $patient->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.patients.force-delete', $patient->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('patients', [
        'id' => $patient->id,
    ]);

    $this->assertDatabaseHas('registrations', [
        'id' => $registration->id,
        'patient_id' => $patient->id,
    ]);
})->with([
    'active registration' => [false],
    'trashed registration' => [true],
]);

test('a patient with satusehat identity cannot be permanently deleted', function () {
    $patient = ($this->createPatient)([
        'satusehat_patient_id' => 'SATUSEHAT-TEST-001',
    ]);

    $patient->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.patients.force-delete', $patient->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('patients', [
        'id' => $patient->id,
    ]);
});

test('non-admin users cannot manage patients', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $patient = ($this->createPatient)();

    $this->actingAs($user)
        ->get(route('admin.patients.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.patients.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.patients.store'), ($this->patientData)())
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.patients.destroy', $patient))
        ->assertForbidden();

    $this->assertDatabaseHas('patients', [
        'id' => $patient->id,
        'deleted_at' => null,
    ]);
})->with([
    'cashier',
    'doctor',
]);

test('cashier cannot synchronize a patient with satusehat', function () {
    $cashier = User::factory()->create();
    $cashier->assignRole('cashier');

    $patient = ($this->createPatient)([
        'nik' => '3301010101010001',
    ]);

    $this->mock(SatusehatPatientService::class)
        ->shouldNotReceive('sync');

    $this->actingAs($cashier)
        ->post(route('admin.patients.sync-satusehat', $patient))
        ->assertForbidden();
});

test('patient synchronization requires a nik', function () {
    $patient = ($this->createPatient)([
        'nik' => null,
    ]);

    $this->mock(SatusehatPatientService::class)
        ->shouldNotReceive('sync');

    $this->actingAs($this->admin)
        ->post(route('admin.patients.sync-satusehat', $patient))
        ->assertSessionHas('error');
});

test('satusehat synchronization errors do not expose technical details', function () {
    $patient = ($this->createPatient)([
        'nik' => '3301010101010001',
    ]);

    $this->mock(SatusehatPatientService::class)
        ->shouldReceive('sync')
        ->once()
        ->andThrow(new RuntimeException('Sensitive technical error'));

    $this->actingAs($this->admin)
        ->post(route('admin.patients.sync-satusehat', $patient))
        ->assertSessionHas(
            'error',
            'Unable to synchronize patient with SATUSEHAT. Verify the patient data or try again later.'
        );
});
