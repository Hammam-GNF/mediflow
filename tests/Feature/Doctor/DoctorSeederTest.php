<?php

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use Database\Seeders\DoctorSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    DB::table('doctor_code_sequences')
        ->where('id', 1)
        ->update([
            'last_number' => 0,
        ]);
});

test('doctor seeder creates profiles using sequential doctor codes', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $first = User::factory()->create();
    $first->assignRole('doctor');

    $second = User::factory()->create();
    $second->assignRole('doctor');

    $this->seed(DoctorSeeder::class);

    $this->assertDatabaseHas('doctors', [
        'user_id' => $first->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-0001',
        'nik' => null,
        'phone' => null,
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('doctors', [
        'user_id' => $second->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-0002',
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 2,
    ]);
});

test('doctor seeder can run repeatedly without duplicating profiles', function () {
    Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $this->seed(DoctorSeeder::class);
    $this->seed(DoctorSeeder::class);

    expect(Doctor::withTrashed()->count())->toBe(1);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 1,
    ]);
});

test('doctor seeder does not duplicate soft deleted doctor profiles', function () {
    Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $this->seed(DoctorSeeder::class);

    $doctor = Doctor::where('user_id', $user->id)
        ->firstOrFail();

    $doctor->delete();

    $this->seed(DoctorSeeder::class);

    expect(Doctor::withTrashed()->count())->toBe(1)
        ->and(Doctor::count())->toBe(0);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 1,
    ]);
});

test('doctor seeder requires an active polyclinic when a profile is missing', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    expect(fn () => $this->seed(DoctorSeeder::class))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseCount('doctors', 0);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 0,
    ]);
});

test('doctor seeder does not require a polyclinic when no doctor profiles are missing', function () {
    $this->seed(DoctorSeeder::class);

    $this->assertDatabaseCount('doctors', 0);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 0,
    ]);
});
