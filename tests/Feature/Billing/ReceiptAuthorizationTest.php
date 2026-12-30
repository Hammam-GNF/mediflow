<?php

use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->otherCashier = User::factory()->create();
    $this->otherCashier->assignRole('cashier');

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Receipt Testing',
    ]);

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-RECEIPT-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-RECEIPT-001',
        'name' => 'Pasien Receipt Testing',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-RECEIPT-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-RECEIPT-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 100000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 100000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now(),
        'opening_balance' => 100000,
        'status' => 'open',
    ]);

    $this->payment = app(PaymentService::class)->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'cash',
            'amount' => '100000.00',
        ],
    );
});

test('admin can view receipt and download receipt pdf', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.receipts.show', $this->payment))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.receipts.pdf.download', $this->payment))
        ->assertDownload(
            $this->payment->payment_number.'.pdf'
        );
});

test('cashier can view and download their own receipt', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.receipts.show', $this->payment))
        ->assertOk();

    $this->actingAs($this->cashier)
        ->get(route('admin.receipts.pdf.download', $this->payment))
        ->assertDownload(
            $this->payment->payment_number.'.pdf'
        );
});

test('cashier cannot access another cashier receipt', function () {
    $this->actingAs($this->otherCashier)
        ->get(route('admin.receipts.show', $this->payment))
        ->assertForbidden();

    $this->actingAs($this->otherCashier)
        ->get(route('admin.receipts.pdf', $this->payment))
        ->assertForbidden();
});

test('guest cannot access receipt', function () {
    $this->get(route('admin.receipts.show', $this->payment))
        ->assertRedirect(route('login'));

    $this->get(route('admin.receipts.pdf', $this->payment))
        ->assertRedirect(route('login'));
});
