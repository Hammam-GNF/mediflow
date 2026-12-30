<?php

use App\Models\Medication;
use App\Models\User;
use App\Services\Medication\MedicationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->doctor = User::factory()->create();
    $this->doctor->assignRole('doctor');

    $this->service = app(MedicationService::class);

    $this->attributes = [
        'name' => 'Paracetamol',
        'unit' => 'Tablet',
        'price' => 5000,
        'is_active' => true,
    ];

    $this->payload = [
        ...$this->attributes,
        'current_stock' => 100,
    ];
});

it('allows admin to create medication', function () {
    $response = $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store'),
            $this->payload
        );

    $response
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('medications', [
        'code' => 'MED000001',
        'name' => 'Paracetamol',
        'unit' => 'Tablet',
        'price' => 5000,
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'current_stock' => 100,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'type' => 'in',
        'quantity' => 100,
        'notes' => 'Initial stock',
        'user_id' => $this->admin->id,
    ]);
});

it('allows cashier to create medication under current route permissions', function () {
    $response = $this->actingAs($this->cashier)
        ->post(
            route('admin.medications.store'),
            $this->payload
        );

    $response
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medications', [
        'name' => 'Paracetamol',
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'user_id' => $this->cashier->id,
        'quantity' => 100,
    ]);
});

it('forbids doctor from creating medication', function () {
    $this->actingAs($this->doctor)
        ->post(
            route('admin.medications.store'),
            $this->payload
        )
        ->assertForbidden();

    $this->assertDatabaseCount('medications', 0);
    $this->assertDatabaseCount('medication_stocks', 0);
    $this->assertDatabaseCount('stock_movements', 0);
});

it('redirects guests to login when creating medication', function () {
    $this->post(
        route('admin.medications.store'),
        $this->payload
    )->assertRedirect(route('login'));

    $this->assertDatabaseCount('medications', 0);
});

it('validates medication creation data', function () {
    $response = $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store'),
            [
                'name' => '',
                'unit' => '',
                'price' => -1,
                'current_stock' => -1,
            ]
        );

    $response->assertSessionHasErrors([
        'name',
        'unit',
        'price',
        'current_stock',
    ]);

    $this->assertDatabaseCount('medications', 0);
    $this->assertDatabaseCount('medication_stocks', 0);
    $this->assertDatabaseCount('stock_movements', 0);
});

it('ignores manually submitted medication code', function () {
    $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store'),
            [
                ...$this->payload,
                'code' => 'CUSTOM-CODE',
            ]
        )
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medications', [
        'code' => 'MED000001',
    ]);

    $this->assertDatabaseMissing('medications', [
        'code' => 'CUSTOM-CODE',
    ]);
});

it('updates medication master data without changing code or stock', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $originalCode = $medication->code;

    $response = $this->actingAs($this->admin)
        ->put(
            route('admin.medications.update', $medication),
            [
                'name' => 'Paracetamol 500mg',
                'unit' => 'Strip',
                'price' => 7500,
                'is_active' => true,
                'code' => 'CUSTOM-CODE',
                'current_stock' => 9999,
            ]
        );

    $response
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medications', [
        'id' => $medication->id,
        'code' => $originalCode,
        'name' => 'Paracetamol 500mg',
        'unit' => 'Strip',
        'price' => 7500,
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);

    $this->assertDatabaseHas('activity_log', [
        'event' => 'medication_updated',
        'subject_id' => $medication->id,
        'subject_type' => Medication::class,
        'causer_id' => $this->admin->id,
    ]);
});

it('adds stock through the adjustment endpoint', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store-adjustment', $medication),
            [
                'type' => 'in',
                'quantity' => 25,
                'notes' => 'Stock replenishment',
            ]
        )
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 125,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $medication->id,
        'type' => 'in',
        'quantity' => 25,
        'notes' => 'Stock replenishment',
        'user_id' => $this->admin->id,
    ]);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('removes stock through the adjustment endpoint', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store-adjustment', $medication),
            [
                'type' => 'out',
                'quantity' => 30,
                'notes' => 'Damaged stock',
            ]
        )
        ->assertRedirect(route('admin.medications.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 70,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $medication->id,
        'type' => 'out',
        'quantity' => 30,
        'notes' => 'Damaged stock',
        'user_id' => $this->admin->id,
    ]);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('rejects stock adjustment exceeding available stock', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store-adjustment', $medication),
            [
                'type' => 'out',
                'quantity' => 101,
                'notes' => 'Invalid adjustment',
            ]
        )
        ->assertSessionHasErrors();

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
});

it('rejects zero adjustment quantity', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->admin)
        ->post(
            route('admin.medications.store-adjustment', $medication),
            [
                'type' => 'in',
                'quantity' => 0,
            ]
        )
        ->assertSessionHasErrors('quantity');

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
});

it('forbids doctor from adjusting medication stock', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->doctor)
        ->post(
            route('admin.medications.store-adjustment', $medication),
            [
                'type' => 'out',
                'quantity' => 10,
            ]
        )
        ->assertForbidden();

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
});

it('toggles medication activation status', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        $this->admin->id
    );

    $this->actingAs($this->admin)
        ->delete(
            route('admin.medications.destroy', $medication)
        )
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medications', [
        'id' => $medication->id,
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)
        ->delete(
            route('admin.medications.destroy', $medication)
        )
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('medications', [
        'id' => $medication->id,
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseHas('activity_log', [
        'event' => 'medication_status_changed',
        'subject_id' => $medication->id,
        'subject_type' => Medication::class,
        'causer_id' => $this->admin->id,
        'description' => 'Medication deactivated',
    ]);

    $this->assertDatabaseHas('activity_log', [
        'event' => 'medication_status_changed',
        'subject_id' => $medication->id,
        'subject_type' => Medication::class,
        'causer_id' => $this->admin->id,
        'description' => 'Medication activated',
    ]);
});
