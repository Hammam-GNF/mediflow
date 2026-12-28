<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->doctor = User::factory()->create();
    $this->doctor->assignRole('doctor');
});

test('admin can access settings', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.settings.index'))
        ->assertOk();
});

test('cashier cannot access settings', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.settings.index'))
        ->assertForbidden();
});

test('doctor cannot access settings', function () {
    $this->actingAs($this->doctor)
        ->get(route('admin.settings.index'))
        ->assertForbidden();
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

test('doctor cannot access activity logs', function () {
    $this->actingAs($this->doctor)
        ->get(route('admin.activity-logs.index'))
        ->assertForbidden();
});
