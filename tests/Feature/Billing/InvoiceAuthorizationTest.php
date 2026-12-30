<?php

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->doctorUser = User::factory()->create();
    $this->doctorUser->assignRole('doctor');

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Pengujian Invoice Authorization',
    ]);

    $doctor = Doctor::create([
        'user_id' => $this->doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-AUTH-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-AUTH-001',
        'name' => 'Pasien Pengujian Otorisasi',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-AUTH-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-AUTH-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 100000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 100000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);
});

test('admin can view invoice index and detail', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.invoices.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.invoices.show', $this->invoice))
        ->assertOk();
});

test('cashier can view invoice index and detail', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.invoices.index'))
        ->assertOk();

    $this->actingAs($this->cashier)
        ->get(route('admin.invoices.show', $this->invoice))
        ->assertOk();
});

test('doctor cannot access invoice index or detail', function () {
    $this->actingAs($this->doctorUser)
        ->get(route('admin.invoices.index'))
        ->assertForbidden();

    $this->actingAs($this->doctorUser)
        ->get(route('admin.invoices.show', $this->invoice))
        ->assertForbidden();
});

test('guest cannot access invoice index or detail', function () {
    $this->get(route('admin.invoices.index'))
        ->assertRedirect(route('login'));

    $this->get(route('admin.invoices.show', $this->invoice))
        ->assertRedirect(route('login'));
});

test('cashier cannot update invoice discount', function () {
    $this->actingAs($this->cashier)
        ->patch(route('admin.invoices.discount', $this->invoice), [
            'discount_amount' => 10000,
        ])
        ->assertForbidden();

    expect($this->invoice->fresh()->discount_amount)
        ->toBe('0.00');
});

test('doctor cannot update invoice discount', function () {
    $this->actingAs($this->doctorUser)
        ->patch(route('admin.invoices.discount', $this->invoice), [
            'discount_amount' => 10000,
        ])
        ->assertForbidden();

    expect($this->invoice->fresh()->discount_amount)
        ->toBe('0.00');
});

test('guest cannot update invoice discount', function () {
    $this->patch(route('admin.invoices.discount', $this->invoice), [
        'discount_amount' => 10000,
    ])->assertRedirect(route('login'));

    expect($this->invoice->fresh()->discount_amount)
        ->toBe('0.00');
});

test('admin can update invoice discount', function () {
    app(\App\Services\Billing\InvoiceService::class)
        ->addItem($this->invoice, [
            'item_name' => 'Konsultasi Dokter',
            'quantity' => '1',
            'unit_price' => '100000',
        ]);

    $this->actingAs($this->admin)
        ->patch(route('admin.invoices.discount', $this->invoice), [
            'discount_amount' => 10000,
        ])
        ->assertRedirect();

    expect($this->invoice->fresh()->discount_amount)
        ->toBe('10000.00')
        ->and($this->invoice->fresh()->total_amount)
        ->toBe('90000.00');
});
