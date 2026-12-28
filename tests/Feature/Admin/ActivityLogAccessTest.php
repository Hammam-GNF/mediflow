<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');
});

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
