<?php

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use App\Services\Satusehat\SatusehatPractitionerService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $this->doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-0001',
        'nik' => '3301010101010001',
        'is_active' => true,
    ]);
});

test('admin can sync a doctor with satusehat', function () {
    $service = Mockery::mock(SatusehatPractitionerService::class);

    $service->shouldReceive('sync')
        ->once()
        ->with(Mockery::on(
            fn (Doctor $doctor) => $doctor->is($this->doctor)
        ))
        ->andReturn($this->doctor);

    $this->app->instance(
        SatusehatPractitionerService::class,
        $service
    );

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.index'))
        ->post(route('admin.doctors.sync-satusehat', $this->doctor))
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHas(
            'success',
            'Doctor synced successfully.'
        )
        ->assertSessionMissing('error');
});

test('doctor sync failure returns a generic error message', function () {
    Log::spy();

    $service = Mockery::mock(SatusehatPractitionerService::class);

    $service->shouldReceive('sync')
        ->once()
        ->andThrow(new RuntimeException('Internal API error.'));

    $this->app->instance(
        SatusehatPractitionerService::class,
        $service
    );

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.index'))
        ->post(route('admin.doctors.sync-satusehat', $this->doctor))
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHas(
            'error',
            'Doctor synchronization failed. Check the doctor data and SATUSEHAT configuration.'
        )
        ->assertSessionMissing('success');

    Log::shouldHaveReceived('warning')
        ->once()
        ->with(
            'Doctor SATUSEHAT synchronization failed.',
            [
                'doctor_id' => $this->doctor->id,
                'exception_type' => RuntimeException::class,
            ]
        );
});

test('non admin users cannot sync a doctor', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $service = Mockery::mock(SatusehatPractitionerService::class);

    $service->shouldNotReceive('sync');

    $this->app->instance(
        SatusehatPractitionerService::class,
        $service
    );

    $this->actingAs($user)
        ->post(route('admin.doctors.sync-satusehat', $this->doctor))
        ->assertForbidden();
})->with([
    'doctor',
    'cashier',
]);
