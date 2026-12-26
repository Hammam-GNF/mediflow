<?php

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->createDoctor = function (Polyclinic $polyclinic): Doctor {
        $user = User::factory()->create();
        $user->assignRole('doctor');

        return Doctor::create([
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'doctor_code' => 'DOC-'.fake()->unique()->numerify('######'),
            'is_active' => true,
        ]);
    };

    $this->createRegistration = function (
        Polyclinic $polyclinic,
        Doctor $doctor
    ): Registration {
        $patientId = DB::table('patients')->insertGetId([
            'medical_record_number' => 'RM-'.fake()->unique()->numerify('######'),
            'name' => 'Patient Testing',
            'gender' => 'male',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Registration::create([
            'registration_number' => 'REG-'.fake()->unique()->numerify('######'),
            'patient_id' => $patientId,
            'doctor_id' => $doctor->id,
            'polyclinic_id' => $polyclinic->id,
            'registration_date' => now(),
            'status' => 'registered',
        ]);
    };
});

test('admin can view polyclinic management', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.polyclinics.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.polyclinics.trash'))
        ->assertOk();
});

test('admin can create a polyclinic', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.polyclinics.store'), [
            'name' => 'Poliklinik Umum',
            'description' => 'Pelayanan umum',
            'satusehat_location_id' => null,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('admin.polyclinics.index'));
    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('polyclinics', [
        'name' => 'Poliklinik Umum',
        'description' => 'Pelayanan umum',
        'is_active' => true,
    ]);
});

test('admin cannot create a polyclinic with a duplicate name', function () {
    Polyclinic::factory()->create([
        'name' => 'Poliklinik Umum',
    ]);

    $response = $this->actingAs($this->admin)
        ->from(route('admin.polyclinics.create'))
        ->post(route('admin.polyclinics.store'), [
            'name' => 'Poliklinik Umum',
            'is_active' => true,
        ]);

    $response->assertSessionHasErrors('name');

    $this->assertDatabaseCount('polyclinics', 1);
});

test('a trashed polyclinic name remains unique', function () {
    $polyclinic = Polyclinic::factory()->create([
        'name' => 'Poliklinik Umum',
    ]);

    $polyclinic->delete();

    $response = $this->actingAs($this->admin)
        ->from(route('admin.polyclinics.create'))
        ->post(route('admin.polyclinics.store'), [
            'name' => 'Poliklinik Umum',
            'is_active' => true,
        ]);

    $response->assertSessionHasErrors('name');

    $this->assertDatabaseCount('polyclinics', 1);
});

test('admin can update a polyclinic without changing its name', function () {
    $polyclinic = Polyclinic::factory()->create([
        'name' => 'Poliklinik Umum',
    ]);

    $response = $this->actingAs($this->admin)
        ->put(route('admin.polyclinics.update', $polyclinic), [
            'name' => 'Poliklinik Umum',
            'description' => 'Deskripsi diperbarui',
            'satusehat_location_id' => null,
            'is_active' => false,
        ]);

    $response->assertRedirect(route('admin.polyclinics.index'));
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('polyclinics', [
        'id' => $polyclinic->id,
        'name' => 'Poliklinik Umum',
        'description' => 'Deskripsi diperbarui',
        'is_active' => false,
    ]);
});

test('admin can soft delete and restore a polyclinic', function () {
    $polyclinic = Polyclinic::factory()->create();

    $this->actingAs($this->admin)
        ->delete(route('admin.polyclinics.destroy', $polyclinic))
        ->assertRedirect(route('admin.polyclinics.index'));

    $this->assertSoftDeleted('polyclinics', [
        'id' => $polyclinic->id,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.polyclinics.restore', $polyclinic->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('polyclinics', [
        'id' => $polyclinic->id,
        'deleted_at' => null,
    ]);
});

test('admin can permanently delete an unreferenced polyclinic', function () {
    $polyclinic = Polyclinic::factory()->create();
    $polyclinic->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.polyclinics.force-delete', $polyclinic->id))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('polyclinics', [
        'id' => $polyclinic->id,
    ]);
});

test('a polyclinic referenced by a doctor cannot be permanently deleted', function (
    bool $trashed
) {
    $polyclinic = Polyclinic::factory()->create();
    $doctor = ($this->createDoctor)($polyclinic);

    if ($trashed) {
        $doctor->delete();
    }

    $polyclinic->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.polyclinics.force-delete', $polyclinic->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('polyclinics', [
        'id' => $polyclinic->id,
    ]);
})->with([
    'active doctor' => [false],
    'trashed doctor' => [true],
]);

test('a polyclinic referenced by a registration cannot be permanently deleted', function (
    bool $trashed
) {
    $polyclinic = Polyclinic::factory()->create();
    $otherPolyclinic = Polyclinic::factory()->create();

    $doctor = ($this->createDoctor)($otherPolyclinic);
    $registration = ($this->createRegistration)($polyclinic, $doctor);

    if ($trashed) {
        $registration->delete();
    }

    $polyclinic->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.polyclinics.force-delete', $polyclinic->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('polyclinics', [
        'id' => $polyclinic->id,
    ]);
})->with([
    'active registration' => [false],
    'trashed registration' => [true],
]);

test('non-admin users cannot manage polyclinics', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $polyclinic = Polyclinic::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.polyclinics.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.polyclinics.destroy', $polyclinic))
        ->assertForbidden();

    $this->assertDatabaseHas('polyclinics', [
        'id' => $polyclinic->id,
        'deleted_at' => null,
    ]);
})->with([
    'doctor',
    'cashier',
]);

test('admin can view polyclinic index data via ajax', function () {
    $active = Polyclinic::factory()->create([
        'is_active' => true,
        'satusehat_location_id' => null,
    ]);

    $inactive = Polyclinic::factory()->create([
        'is_active' => false,
    ]);

    $response = $this->actingAs($this->admin)
        ->getJson(route('admin.polyclinics.index'), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

    $response->assertOk()
        ->assertJsonCount(2, 'data');

    $rows = collect($response->json('data'));

    $activeRow = $rows->firstWhere('id', $active->id);
    $inactiveRow = $rows->firstWhere('id', $inactive->id);

    expect($activeRow)->not->toBeNull();
    expect($inactiveRow)->not->toBeNull();

    expect($activeRow['is_active'])
        ->toContain('Active')
        ->toContain('text-emerald-700');

    expect($inactiveRow['is_active'])
        ->toContain('Inactive')
        ->toContain('text-red-700');

    expect($activeRow['satusehat_location_id'])
        ->toBe('-');

    expect($activeRow['action'])
        ->toContain('Edit')
        ->toContain(route('admin.polyclinics.edit', $active))
        ->toContain('delete-polyclinic-btn')
        ->toContain(route('admin.polyclinics.destroy', $active));
});

test('admin can view trashed polyclinic data via ajax', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $polyclinic->delete();
    $polyclinic->refresh();

    $response = $this->actingAs($this->admin)
        ->getJson(route('admin.polyclinics.trash'), [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

    $response->assertOk()
        ->assertJsonCount(1, 'data');

    $row = $response->json('data.0');

    expect($row['id'])->toEqual($polyclinic->id);

    expect($row['is_active'])
        ->toContain('Active')
        ->toContain('text-emerald-700');

    expect($row['deleted_at'])
        ->toBe($polyclinic->deleted_at->format('Y-m-d H:i:s'));

    expect($row['action'])
        ->toContain('restore-polyclinic-btn')
        ->toContain(route('admin.polyclinics.restore', $polyclinic->id))
        ->toContain('force-delete-btn')
        ->toContain(route('admin.polyclinics.force-delete', $polyclinic->id));
});

test('non-admin users cannot access polyclinic ajax data', function (
    string $role
) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $headers = [
        'X-Requested-With' => 'XMLHttpRequest',
    ];

    $this->actingAs($user)
        ->getJson(route('admin.polyclinics.index'), $headers)
        ->assertForbidden();

    $this->actingAs($user)
        ->getJson(route('admin.polyclinics.trash'), $headers)
        ->assertForbidden();
})->with([
    'doctor',
    'cashier',
]);
