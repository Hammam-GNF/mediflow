<?php

use App\Models\CashierShift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->otherCashier = User::factory()->create();
    $this->otherCashier->assignRole('cashier');

    $this->cashierShift = CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now(),
        'opening_balance' => 100000,
        'status' => 'open',
    ]);

    $this->otherCashierShift = CashierShift::create([
        'user_id' => $this->otherCashier->id,
        'opened_at' => now(),
        'opening_balance' => 200000,
        'status' => 'open',
    ]);
});

test('admin dashboard displays all active cashier shifts', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('currentShifts', function ($shifts) {
            return $shifts->count() === 2
                && $shifts->contains('id', $this->cashierShift->id)
                && $shifts->contains('id', $this->otherCashierShift->id);
        })
        ->assertSee($this->cashier->name)
        ->assertSee($this->otherCashier->name)
        ->assertSee('SATUSEHAT Dashboard')
        ->assertSee('Medical Records');
});

test('cashier dashboard displays only their own active shift', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('currentShifts', function ($shifts) {
            return $shifts->count() === 1
                && $shifts->first()->id === $this->cashierShift->id;
        })
        ->assertSee($this->cashier->name)
        ->assertDontSee($this->otherCashier->name);
});

test('cashier dashboard does not expose medical and satusehat data', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('totalMedicalRecords', null)
        ->assertViewHas('satusehatSuccess', null)
        ->assertViewHas('satusehatFailed', null)
        ->assertViewHas('failedSatusehatRegistrations', function ($registrations) {
            return $registrations->isEmpty();
        })
        ->assertDontSee('SATUSEHAT Dashboard')
        ->assertDontSee('Failed SATUSEHAT Synchronization')
        ->assertDontSee('Medical Records');
});

test('cashier is redirected to admin dashboard from root', function () {
    $this->actingAs($this->cashier)
        ->get('/')
        ->assertRedirect(route('admin.dashboard'));
});

test('doctor is redirected to doctor dashboard from root', function () {
    $doctor = User::factory()->create();
    $doctor->assignRole('doctor');

    $this->actingAs($doctor)
        ->get('/')
        ->assertRedirect(route('doctor.dashboard'));
});

test('cashier sidebar shows operational and billing navigation', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Clinic Operations')
        ->assertSee('Registrations')
        ->assertSee('Queues')
        ->assertSee('Billing')
        ->assertSee('Invoices');
});
