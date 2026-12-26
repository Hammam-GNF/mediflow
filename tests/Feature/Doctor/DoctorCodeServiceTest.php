<?php

use App\Models\Polyclinic;
use App\Models\User;
use App\Services\Doctor\DoctorCodeService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::table('doctor_code_sequences')
        ->where('id', 1)
        ->update([
            'last_number' => 0,
        ]);

    $this->doctorCodeService = app(DoctorCodeService::class);

    $this->polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $this->doctorAttributes = function (): array {
        $user = User::factory()->create();
        $user->assignRole('doctor');

        return [
            'user_id' => $user->id,
            'polyclinic_id' => $this->polyclinic->id,
            'is_active' => true,
        ];
    };

    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
});

test('preview returns the next doctor code without incrementing the sequence', function () {
    expect($this->doctorCodeService->preview())
        ->toBe('DOC-0001');

    expect($this->doctorCodeService->preview())
        ->toBe('DOC-0001');

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 0,
    ]);
});

test('creating doctors generates sequential doctor codes', function () {
    $first = $this->doctorCodeService->create(
        ($this->doctorAttributes)()
    );

    $second = $this->doctorCodeService->create(
        ($this->doctorAttributes)()
    );

    expect($first->doctor_code)->toBe('DOC-0001')
        ->and($second->doctor_code)->toBe('DOC-0002');

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 2,
    ]);

    expect($this->doctorCodeService->preview())
        ->toBe('DOC-0003');
});

test('permanently deleting a doctor does not reuse the doctor code', function () {
    $first = $this->doctorCodeService->create(
        ($this->doctorAttributes)()
    );

    expect($first->doctor_code)->toBe('DOC-0001');

    $first->forceDelete();

    $this->assertDatabaseMissing('doctors', [
        'id' => $first->id,
    ]);

    $second = $this->doctorCodeService->create(
        ($this->doctorAttributes)()
    );

    expect($second->doctor_code)->toBe('DOC-0002');

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 2,
    ]);
});

test('doctor creation and sequence increment roll back together', function () {
    $attributes = ($this->doctorAttributes)();

    try {
        DB::transaction(function () use ($attributes) {
            $this->doctorCodeService->create($attributes);

            throw new RuntimeException('Simulated transaction failure.');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())
            ->toBe('Simulated transaction failure.');
    }

    $this->assertDatabaseMissing('doctors', [
        'user_id' => $attributes['user_id'],
    ]);

    $this->assertDatabaseHas('doctor_code_sequences', [
        'id' => 1,
        'last_number' => 0,
    ]);

    expect($this->doctorCodeService->preview())
        ->toBe('DOC-0001');
});
