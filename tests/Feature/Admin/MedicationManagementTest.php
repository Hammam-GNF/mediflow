<?php

use App\Models\Medication;
use App\Services\Medication\MedicationCodeService;
use App\Services\Medication\MedicationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->service = app(MedicationService::class);

    $this->attributes = [
        'name' => 'Paracetamol',
        'unit' => 'Tablet',
        'price' => 5000,
        'is_active' => true,
    ];
});

it('generates sequential unique medication codes', function () {
    $first = $this->service->create(
        $this->attributes,
        0,
        null
    );

    $second = $this->service->create(
        array_merge($this->attributes, [
            'name' => 'Amoxicillin',
        ]),
        0,
        null
    );

    expect($first->code)->toBe('MED000001')
        ->and($second->code)->toBe('MED000002')
        ->and(app(MedicationCodeService::class)->preview())
        ->toBe('MED000003');

    $this->assertDatabaseHas('medication_code_sequences', [
        'id' => 1,
        'last_number' => 2,
    ]);
});

it('creates medication with initial stock and movement', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    $this->assertDatabaseHas('medications', [
        'id' => $medication->id,
        'code' => 'MED000001',
        'name' => 'Paracetamol',
    ]);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $medication->id,
        'type' => 'in',
        'quantity' => 100,
        'notes' => 'Initial stock',
        'user_id' => null,
    ]);
});

it('creates zero stock without an initial movement', function () {
    $medication = $this->service->create(
        $this->attributes,
        0,
        null
    );

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 0,
    ]);

    $this->assertDatabaseCount('stock_movements', 0);
});

it('rejects negative initial stock', function () {
    expect(fn () => $this->service->create(
        $this->attributes,
        -1,
        null
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('medications', 0);
    $this->assertDatabaseCount('medication_stocks', 0);
    $this->assertDatabaseCount('stock_movements', 0);

    $this->assertDatabaseHas('medication_code_sequences', [
        'id' => 1,
        'last_number' => 0,
    ]);
});

it('increases stock and records an incoming movement', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    $this->service->adjustStock(
        $medication,
        'in',
        25,
        'Stock replenishment',
        null
    );

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 125,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $medication->id,
        'type' => 'in',
        'quantity' => 25,
        'notes' => 'Stock replenishment',
    ]);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('decreases stock and records an outgoing movement', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    $this->service->adjustStock(
        $medication,
        'out',
        30,
        'Damaged stock',
        null
    );

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 70,
    ]);

    $this->assertDatabaseHas('stock_movements', [
        'medication_id' => $medication->id,
        'type' => 'out',
        'quantity' => 30,
        'notes' => 'Damaged stock',
    ]);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('allows outgoing stock equal to available stock', function () {
    $medication = $this->service->create(
        $this->attributes,
        10,
        null
    );

    $this->service->adjustStock(
        $medication,
        'out',
        10,
        null,
        null
    );

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 0,
    ]);

    $this->assertDatabaseCount('stock_movements', 2);
});

it('rejects non-positive adjustment quantities', function (int $quantity) {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    expect(fn () => $this->service->adjustStock(
        $medication,
        'out',
        $quantity,
        null,
        null
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
})->with([
    'zero' => 0,
    'negative' => -10,
]);

it('rejects invalid adjustment types', function (string $type) {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    expect(fn () => $this->service->adjustStock(
        $medication,
        $type,
        10,
        null,
        null
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
})->with([
    'unknown' => 'invalid',
    'unsupported adjustment' => 'adjustment',
]);

it('rejects outgoing stock exceeding available stock', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    expect(fn () => $this->service->adjustStock(
        $medication,
        'out',
        101,
        null,
        null
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('medication_stocks', [
        'medication_id' => $medication->id,
        'current_stock' => 100,
    ]);

    $this->assertDatabaseCount('stock_movements', 1);
});

it('rolls back medication creation when movement insertion fails', function () {
    try {
        $this->service->create(
            $this->attributes,
            100,
            999999
        );

        $this->fail('Expected a foreign key violation.');
    } catch (QueryException $exception) {
        $this->assertDatabaseCount('medications', 0);
        $this->assertDatabaseCount('medication_stocks', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('medication_code_sequences', [
            'id' => 1,
            'last_number' => 0,
        ]);
    }
});

it('rolls back stock adjustment when movement insertion fails', function () {
    $medication = $this->service->create(
        $this->attributes,
        100,
        null
    );

    try {
        $this->service->adjustStock(
            $medication,
            'out',
            25,
            null,
            999999
        );

        $this->fail('Expected a foreign key violation.');
    } catch (QueryException $exception) {
        $this->assertDatabaseHas('medication_stocks', [
            'medication_id' => $medication->id,
            'current_stock' => 100,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }
});
