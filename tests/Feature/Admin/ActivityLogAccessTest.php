<?php

use App\Models\Medication;
use App\Models\User;
use App\Services\Medication\MedicationService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');
});

function createActivityLogMedication(string $name, ?string $userId = null): Medication
{
    return app(MedicationService::class)->create([
        'name' => $name,
        'unit' => 'Tablet',
        'price' => 5000,
        'is_active' => true,
    ], 10, $userId);
}

function activityLogAjaxRequest(array $parameters = [])
{
    return test()->actingAs(test()->admin)
        ->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])
        ->get(route('admin.activity-logs.index', $parameters));
}

test('admin can access activity logs', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.activity-logs.index'))
        ->assertOk();
});

test('cashier cannot access activity logs', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.activity-logs.index'))
        ->assertForbidden();
});

test('activity log pharmacy filter returns medication activities', function () {
    $medication = createActivityLogMedication(
        'Paracetamol',
        (string) $this->admin->id
    );

    $response = activityLogAjaxRequest([
        'module' => 'pharmacy',
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search' => ['value' => ''],
    ]);

    $response->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.target', $medication->name)
        ->assertJsonPath('data.0.module', 'Pharmacy');
});

test('activity log medication event filter returns matching activities', function () {
    $medication = createActivityLogMedication(
        'Amoxicillin',
        (string) $this->admin->id
    );

    $response = activityLogAjaxRequest([
        'event' => 'medication_created',
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search' => ['value' => ''],
    ]);

    $response->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.target', $medication->name)
        ->assertJsonPath('data.0.event', '<span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Medication Created</span>');
});

test('activity log global search finds medication by name', function () {
    $medication = createActivityLogMedication(
        'Cetirizine Search Test',
        (string) $this->admin->id
    );

    $response = activityLogAjaxRequest([
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search' => ['value' => 'Cetirizine Search Test'],
    ]);

    $response->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.target', $medication->name);
});

test('activity log global search finds medication by code', function () {
    $medication = createActivityLogMedication(
        'Medication Code Search Test',
        (string) $this->admin->id
    );

    $response = activityLogAjaxRequest([
        'draw' => 1,
        'start' => 0,
        'length' => 10,
        'search' => ['value' => $medication->code],
    ]);

    $response->assertOk()
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.target', $medication->name);
});

test('activity log filters all SATUSEHAT retry outcome events', function () {
    $events = [
        'satusehat_retry_succeeded' => [
            'label' => 'SATUSEHAT Retry Succeeded',
            'background' => 'bg-emerald-50',
            'text' => 'text-emerald-700',
        ],
        'satusehat_retry_already_synced' => [
            'label' => 'SATUSEHAT Already Synced',
            'background' => 'bg-emerald-50',
            'text' => 'text-emerald-700',
        ],
        'satusehat_retry_in_progress' => [
            'label' => 'SATUSEHAT Retry In Progress',
            'background' => 'bg-amber-50',
            'text' => 'text-amber-700',
        ],
        'satusehat_retry_failed' => [
            'label' => 'SATUSEHAT Retry Failed',
            'background' => 'bg-red-50',
            'text' => 'text-red-700',
        ],
    ];

    foreach ($events as $event => $expected) {
        activity()
            ->causedBy($this->admin)
            ->event($event)
            ->log('SATUSEHAT activity filter test.');

        $expectedHtml = sprintf(
            '<span class="inline-flex rounded-full %s px-3 py-1 text-xs font-semibold %s">%s</span>',
            $expected['background'],
            $expected['text'],
            $expected['label']
        );

        activityLogAjaxRequest([
            'event' => $event,
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => ''],
        ])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.event', $expectedHtml);
    }
});
