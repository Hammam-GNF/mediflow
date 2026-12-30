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

    $this->createRegistration = function (Doctor $doctor): Registration {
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
            'polyclinic_id' => $doctor->polyclinic_id,
            'registration_date' => now(),
            'status' => 'registered',
        ]);
    };
});

test('admin can view doctor management', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.doctors.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.doctors.create'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.doctors.trash'))
        ->assertOk();
});

test('admin can create a doctor', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.doctors.store'), [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'nik' => '3301010101010001',
            'sip_number' => 'SIP-TEST-001',
            'phone' => '081234567890',
            'address' => 'Alamat Testing',
            'is_active' => true,
        ]);

    $response->assertRedirect(route('admin.doctors.index'));
    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('doctors', [
        'user_id' => $user->id,
        'polyclinic_id' => $polyclinic->id,
        'nik' => '3301010101010001',
        'sip_number' => 'SIP-TEST-001',
        'phone' => '081234567890',
        'address' => 'Alamat Testing',
        'is_active' => true,
    ]);
});

test('a doctor profile requires a doctor role account', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.create'))
        ->post(route('admin.doctors.store'), [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('user_id');

    $this->assertDatabaseMissing('doctors', [
        'user_id' => $user->id,
    ]);
})->with([
    'admin',
    'cashier',
]);

test('a user cannot have multiple doctor profiles', function (bool $trashed) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    if ($trashed) {
        $doctor->delete();
    }

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.create'))
        ->post(route('admin.doctors.store'), [
            'user_id' => $doctor->user_id,
            'polyclinic_id' => $polyclinic->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('user_id');

    $this->assertDatabaseCount('doctors', 1);
})->with([
    'active profile' => [false],
    'trashed profile' => [true],
]);

test('a doctor cannot be assigned to an inactive polyclinic on creation', function () {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.create'))
        ->post(route('admin.doctors.store'), [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('polyclinic_id');

    $this->assertDatabaseMissing('doctors', [
        'user_id' => $user->id,
    ]);
});

test('admin can update a doctor', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $newPolyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $newPolyclinic->id,
            'nik' => '3301010101010002',
            'sip_number' => 'SIP-UPDATED',
            'phone' => '081234567890',
            'address' => 'Alamat diperbarui',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'polyclinic_id' => $newPolyclinic->id,
        'nik' => '3301010101010002',
        'sip_number' => 'SIP-UPDATED',
        'is_active' => false,
    ]);
});

test('a doctor can retain their current inactive polyclinic', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $polyclinic->update([
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
    ]);
});

test('a doctor cannot be moved to another inactive polyclinic', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $inactivePolyclinic = Polyclinic::factory()->create([
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.edit', $doctor))
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $inactivePolyclinic->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('polyclinic_id');

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
    ]);
});

test('a doctor nik must contain exactly 16 digits', function (string $nik) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.edit', $doctor))
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'nik' => $nik,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('nik');
})->with([
    'too short' => ['123456789012345'],
    'too long' => ['12345678901234567'],
    'contains letters' => ['330101010101000A'],
]);

test('doctor creation validates phone format', function (
    ?string $phone,
    bool $valid
) {
    $user = User::factory()->create();
    $user->assignRole('doctor');

    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->from(route('admin.doctors.create'))
        ->post(route('admin.doctors.store'), [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'phone' => $phone,
            'is_active' => true,
        ]);

    if ($valid) {
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.doctors.index'));

        $this->assertDatabaseHas('doctors', [
            'user_id' => $user->id,
            'phone' => $phone,
        ]);

        return;
    }

    $response->assertSessionHasErrors('phone');

    $this->assertDatabaseMissing('doctors', [
        'user_id' => $user->id,
    ]);
})->with([
    'empty' => [null, true],
    'local number' => ['081234567890', true],
    'international number' => ['+6281234567890', true],
    'minimum length' => ['12345678', true],
    'maximum length' => ['123456789012345', true],
    'too short' => ['1234567', false],
    'too long' => ['1234567890123456', false],
    'contains letters' => ['0812abc3456', false],
    'contains hyphens' => ['0812-3456-7890', false],
    'plus in the middle' => ['0812+34567890', false],
    'double plus' => ['++628123456789', false],
]);

test('doctor update validates phone format', function (
    ?string $phone,
    bool $valid
) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->update([
        'phone' => '081234567890',
    ]);

    $response = $this->actingAs($this->admin)
        ->from(route('admin.doctors.edit', $doctor))
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'phone' => $phone,
            'is_active' => true,
        ]);

    if ($valid) {
        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.doctors.index'));

        $this->assertDatabaseHas('doctors', [
            'id' => $doctor->id,
            'phone' => $phone,
        ]);

        return;
    }

    $response->assertSessionHasErrors('phone');

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'phone' => '081234567890',
    ]);
})->with([
    'empty' => [null, true],
    'local number' => ['081234567890', true],
    'international number' => ['+6281234567890', true],
    'minimum length' => ['12345678', true],
    'maximum length' => ['123456789012345', true],
    'too short' => ['1234567', false],
    'too long' => ['1234567890123456', false],
    'contains letters' => ['0812abc3456', false],
    'contains hyphens' => ['0812-3456-7890', false],
    'plus in the middle' => ['0812+34567890', false],
    'double plus' => ['++628123456789', false],
]);

test('admin can soft delete and restore a doctor', function () {
    $polyclinic = Polyclinic::factory()->create();
    $doctor = ($this->createDoctor)($polyclinic);

    $this->actingAs($this->admin)
        ->delete(route('admin.doctors.destroy', $doctor))
        ->assertRedirect(route('admin.doctors.index'));

    $this->assertSoftDeleted('doctors', [
        'id' => $doctor->id,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.restore', $doctor->id))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'deleted_at' => null,
    ]);
});

test('admin can permanently delete an unreferenced doctor', function () {
    $polyclinic = Polyclinic::factory()->create();
    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.doctors.force-delete', $doctor->id))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('doctors', [
        'id' => $doctor->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $doctor->user_id,
    ]);
});

test('a doctor referenced by a registration cannot be permanently deleted', function (
    bool $trashed
) {
    $polyclinic = Polyclinic::factory()->create();
    $doctor = ($this->createDoctor)($polyclinic);

    $registration = ($this->createRegistration)($doctor);

    if ($trashed) {
        $registration->delete();
    }

    $doctor->delete();

    $this->actingAs($this->admin)
        ->delete(route('admin.doctors.force-delete', $doctor->id))
        ->assertSessionHas('error');

    $this->assertSoftDeleted('doctors', [
        'id' => $doctor->id,
    ]);
})->with([
    'active registration' => [false],
    'trashed registration' => [true],
]);

test('non-admin users cannot manage doctors', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $polyclinic = Polyclinic::factory()->create();
    $doctor = ($this->createDoctor)($polyclinic);

    $this->actingAs($user)
        ->get(route('admin.doctors.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.doctors.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.doctors.destroy', $doctor))
        ->assertForbidden();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'deleted_at' => null,
    ]);
})->with([
    'doctor',
    'cashier',
]);

test('a doctor nik cannot be reused', function (bool $trashed) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->update([
        'nik' => '3301010101010001',
    ]);

    if ($trashed) {
        $doctor->delete();
    }

    $user = User::factory()->create();
    $user->assignRole('doctor');

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.create'))
        ->post(route('admin.doctors.store'), [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic->id,
            'nik' => '3301010101010001',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('nik');

    $this->assertDatabaseMissing('doctors', [
        'user_id' => $user->id,
    ]);
})->with([
    'active doctor' => [false],
    'trashed doctor' => [true],
]);

test('a doctor cannot use another doctors nik', function (bool $trashed) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $first = ($this->createDoctor)($polyclinic);
    $second = ($this->createDoctor)($polyclinic);

    $first->update([
        'nik' => '3301010101010001',
    ]);

    $second->update([
        'nik' => '3301010101010002',
    ]);

    if ($trashed) {
        $first->delete();
    }

    $this->actingAs($this->admin)
        ->from(route('admin.doctors.edit', $second))
        ->put(route('admin.doctors.update', $second), [
            'polyclinic_id' => $polyclinic->id,
            'nik' => '3301010101010001',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('nik');

    $this->assertDatabaseHas('doctors', [
        'id' => $second->id,
        'nik' => '3301010101010002',
    ]);
})->with([
    'active doctor' => [false],
    'trashed doctor' => [true],
]);

test('multiple doctors can have a null nik', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $first = ($this->createDoctor)($polyclinic);
    $second = ($this->createDoctor)($polyclinic);

    $this->assertDatabaseHas('doctors', [
        'id' => $first->id,
        'nik' => null,
    ]);

    $this->assertDatabaseHas('doctors', [
        'id' => $second->id,
        'nik' => null,
    ]);
});

test('updating a doctor without changing nik preserves satusehat identity', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->update([
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'practitioner-test-001',
        'satusehat_synced_at' => now(),
    ]);

    $syncedAt = $doctor->fresh()->getRawOriginal('satusehat_synced_at');

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'nik' => '3301010101010001',
            'phone' => '081234567890',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'nik' => '3301010101010001',
        'phone' => '081234567890',
        'satusehat_practitioner_id' => 'practitioner-test-001',
        'satusehat_synced_at' => $syncedAt,
    ]);
});

test('changing or clearing nik resets satusehat identity', function (?string $newNik) {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->update([
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'practitioner-test-001',
        'satusehat_synced_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'nik' => $newNik,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'nik' => $newNik,
        'satusehat_practitioner_id' => null,
        'satusehat_synced_at' => null,
    ]);
})->with([
    'nik changed' => ['3301010101010002'],
    'nik cleared' => [null],
]);

test('omitting nik during update preserves satusehat identity', function () {
    $polyclinic = Polyclinic::factory()->create([
        'is_active' => true,
    ]);

    $doctor = ($this->createDoctor)($polyclinic);

    $doctor->update([
        'nik' => '3301010101010001',
        'satusehat_practitioner_id' => 'practitioner-test-001',
        'satusehat_synced_at' => now(),
    ]);

    $syncedAt = $doctor->fresh()->getRawOriginal('satusehat_synced_at');

    $this->actingAs($this->admin)
        ->put(route('admin.doctors.update', $doctor), [
            'polyclinic_id' => $polyclinic->id,
            'phone' => '081234567890',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.doctors.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('doctors', [
        'id' => $doctor->id,
        'nik' => '3301010101010001',
        'phone' => '081234567890',
        'satusehat_practitioner_id' => 'practitioner-test-001',
        'satusehat_synced_at' => $syncedAt,
    ]);
});

test('doctor management can search related columns through datatables ajax', function () {
    $targetPolyclinic = Polyclinic::factory()->create([
        'name' => 'Polyclinic Search Target',
    ]);

    $otherPolyclinic = Polyclinic::factory()->create([
        'name' => 'Other Polyclinic',
    ]);

    $targetDoctor = ($this->createDoctor)($targetPolyclinic);
    $targetDoctor->user->update([
        'name' => 'Doctor Search Target',
        'email' => 'doctor.search.target@example.com',
    ]);

    ($this->createDoctor)($otherPolyclinic);

    $columns = [
        ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => false],
        ['data' => 'doctor_code', 'name' => 'doctor_code', 'searchable' => true],
        ['data' => 'nik', 'name' => 'nik', 'searchable' => true],
        ['data' => 'satusehat_status', 'name' => 'satusehat_status', 'searchable' => false],
        ['data' => 'doctor_name', 'name' => 'doctor_name', 'searchable' => 'true'],
        ['data' => 'polyclinic', 'name' => 'polyclinic', 'searchable' => 'true'],
        ['data' => 'user_account', 'name' => 'user_account', 'searchable' => 'true'],
        ['data' => 'phone', 'name' => 'phone', 'searchable' => true],
        ['data' => 'is_active', 'name' => 'is_active', 'searchable' => false],
        ['data' => 'action', 'name' => 'action', 'searchable' => false],
    ];

    $searchColumn = function (int $index, string $keyword) use ($columns) {
        foreach ($columns as $columnIndex => &$column) {
            $column['search'] = [
                'value' => $columnIndex === $index ? $keyword : '',
                'regex' => 'false',
            ];
        }

        return $columns;
    };

    $searchCases = [
        'doctor name' => [4, 'Doctor Search Target'],
        'polyclinic name' => [5, 'Polyclinic Search Target'],
        'user account email' => [6, 'doctor.search.target@example.com'],
    ];

    foreach ($searchCases as $label => [$columnIndex, $keyword]) {
        $response = $this->actingAs($this->admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('admin.doctors.index', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => [
                    'value' => '',
                    'regex' => 'false',
                ],
                'columns' => $searchColumn($columnIndex, $keyword),
            ]));

        $response->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.doctor_code', $targetDoctor->doctor_code);
    }
});

test('doctor trash can search related columns through datatables ajax', function () {
    $targetPolyclinic = Polyclinic::factory()->create([
        'name' => 'Trash Polyclinic Target',
    ]);

    $otherPolyclinic = Polyclinic::factory()->create([
        'name' => 'Other Trash Polyclinic',
    ]);

    $targetDoctor = ($this->createDoctor)($targetPolyclinic);

    $targetDoctor->user->update([
        'email' => 'trash.doctor.target@example.com',
    ]);

    $otherDoctor = ($this->createDoctor)($otherPolyclinic);

    $targetDoctor->delete();
    $otherDoctor->delete();

    $columns = [
        ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
        ['data' => 'doctor_code', 'name' => 'doctor_code', 'searchable' => 'true'],
        ['data' => 'polyclinic', 'name' => 'polyclinic', 'searchable' => 'true'],
        ['data' => 'user_account', 'name' => 'user_account', 'searchable' => 'true'],
        ['data' => 'deleted_at', 'name' => 'deleted_at', 'searchable' => 'true'],
        ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false'],
        ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
    ];

    $searchCases = [
        'polyclinic name' => [2, 'Trash Polyclinic Target'],
        'user account email' => [3, 'trash.doctor.target@example.com'],
    ];

    foreach ($searchCases as [$columnIndex, $keyword]) {
        $searchColumns = $columns;

        foreach ($searchColumns as $index => &$column) {
            $column['search'] = [
                'value' => $index === $columnIndex ? $keyword : '',
                'regex' => 'false',
            ];
        }
        unset($column);

        $response = $this->actingAs($this->admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('admin.doctors.trash', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => [
                    'value' => '',
                    'regex' => 'false',
                ],
                'columns' => $searchColumns,
            ]));

        $response->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.doctor_code', $targetDoctor->doctor_code);
    }
});
