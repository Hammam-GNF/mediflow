<?php

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

test('admin can create a user with a selected role', function (string $role) {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'User Testing',
            'email' => 'user.testing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => $role,
        ]);

    $response->assertRedirect(route('admin.users.index'));
    $response->assertSessionHasNoErrors();

    $user = User::where('email', 'user.testing@example.com')
        ->firstOrFail();

    expect($user->name)->toBe('User Testing');
    expect($user->hasRole($role))->toBeTrue();
    expect(Hash::check('Password123!', $user->password))->toBeTrue();
})->with([
    'admin',
    'doctor',
    'cashier',
]);

test('creating a user requires matching password confirmation', function () {
    $response = $this->actingAs($this->admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'User Testing',
            'email' => 'user.testing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword123!',
            'role' => 'doctor',
        ]);

    $response->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', [
        'email' => 'user.testing@example.com',
    ]);
});

test('creating a user requires a unique email', function () {
    $response = $this->actingAs($this->admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'Duplicate User',
            'email' => $this->admin->email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'doctor',
        ]);

    $response->assertSessionHasErrors('email');

    $this->assertDatabaseCount('users', 1);
});

test('creating a user requires a valid role', function () {
    $response = $this->actingAs($this->admin)
        ->from(route('admin.users.create'))
        ->post(route('admin.users.store'), [
            'name' => 'User Testing',
            'email' => 'user.testing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'invalid-role',
        ]);

    $response->assertSessionHasErrors('role');

    $this->assertDatabaseMissing('users', [
        'email' => 'user.testing@example.com',
    ]);
});

test('admin can update a user and change their role', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $response = $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Updated User',
            'email' => 'updated.user@example.com',
            'role' => 'cashier',
        ]);

    $response->assertRedirect(route('admin.users.index'));
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Updated User',
        'email' => 'updated.user@example.com',
    ]);

    $user->refresh();

    expect($user->hasRole('cashier'))->toBeTrue();
    expect($user->hasRole('doctor'))->toBeFalse();
});

test('admin can update a user without changing their email', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $response = $this->actingAs($this->admin)
        ->put(route('admin.users.update', $user), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => 'doctor',
        ]);

    $response->assertRedirect(route('admin.users.index'));
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Updated Name',
        'email' => $user->email,
    ]);
});

test('admin can update a user password', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $response = $this->actingAs($this->admin)
        ->put(route('admin.users.update-password', $user), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

    $response->assertRedirect(route('admin.users.index'));
    $response->assertSessionHasNoErrors();

    $user->refresh();

    expect(Hash::check('NewPassword123!', $user->password))->toBeTrue();
});

test('updating a password requires matching confirmation', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $originalPassword = $user->password;

    $response = $this->actingAs($this->admin)
        ->from(route('admin.users.change-password', $user))
        ->put(route('admin.users.update-password', $user), [
            'password' => 'NewPassword123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

    $response->assertSessionHasErrors('password');

    expect($user->refresh()->password)->toBe($originalPassword);
});

test('admin can soft delete a user', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $user));

    $response->assertRedirect(route('admin.users.index'));

    $this->assertSoftDeleted('users', [
        'id' => $user->id,
    ]);
});

test('admin can restore a deleted user', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');
    $user->delete();

    $response = $this->actingAs($this->admin)
        ->put(route('admin.users.restore', $user->id));

    $response->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'deleted_at' => null,
    ]);
});

test('admin can permanently delete a trashed user', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');
    $user->delete();

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.users.force-delete', $user->id));

    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('users', [
        'id' => $user->id,
    ]);
});

test('a user with a doctor profile cannot change to another role', function (
    bool $trashed
) {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create();

    $doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-TEST-001',
        'is_active' => true,
    ]);

    if ($trashed) {
        $doctor->delete();
    }

    $this->actingAs($this->admin)
        ->from(route('admin.users.edit', $user))
        ->put(route('admin.users.update', $user), [
            'name' => 'Updated User',
            'email' => $user->email,
            'role' => 'cashier',
        ])
        ->assertSessionHasErrors('role');

    expect($user->refresh()->hasRole('doctor'))->toBeTrue();
    expect($user->hasRole('cashier'))->toBeFalse();
})->with([
    'active doctor profile' => [false],
    'trashed doctor profile' => [true],
]);

test('a user with a doctor profile cannot be permanently deleted', function (
    bool $trashed
) {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create();

    $doctor = Doctor::create([
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-TEST-001',
        'is_active' => true,
    ]);

    if ($trashed) {
        $doctor->delete();
    }

    $user->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.users.force-delete', $user->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('users', [
        'id' => $user->id,
    ]);

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'user_id' => $user->id,
    ]);
})->with([
    'active doctor profile' => [false],
    'trashed doctor profile' => [true],
]);

test('user trash can search by role through datatables ajax', function () {
    $targetUser = User::factory()->create([
        'name' => 'Deleted Doctor',
        'email' => 'deleted.doctor@example.com',
    ]);
    $targetUser->assignRole('doctor');
    $targetUser->delete();

    $otherUser = User::factory()->create([
        'name' => 'Deleted Cashier',
        'email' => 'deleted.cashier@example.com',
    ]);
    $otherUser->assignRole('cashier');
    $otherUser->delete();

    $columns = [
        ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
        ['data' => 'name', 'name' => 'name', 'searchable' => 'true'],
        ['data' => 'email', 'name' => 'email', 'searchable' => 'true'],
        ['data' => 'role', 'name' => 'role', 'searchable' => 'true'],
        ['data' => 'deleted_at', 'name' => 'deleted_at', 'searchable' => 'true'],
        ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
    ];

    foreach ($columns as $index => &$column) {
        $column['search'] = [
            'value' => $index === 3 ? 'doctor' : '',
            'regex' => 'false',
        ];
    }
    unset($column);

    $response = $this->actingAs($this->admin)
        ->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->getJson(route('admin.users.trash', [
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
        ->assertJsonPath('data.0.email', 'deleted.doctor@example.com');
});
