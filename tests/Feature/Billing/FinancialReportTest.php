<?php

use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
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

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Laporan',
    ]);

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-REPORT-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-REPORT-001',
        'name' => 'Pasien Laporan',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-REPORT-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-REPORT-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 100000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 100000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $this->closedShift = CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now()->subDays(3),
        'closed_at' => now()->subDays(2),
        'opening_balance' => 100000,
        'closing_balance' => 200000,
        'status' => 'closed',
    ]);

    $this->openShift = CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now(),
        'opening_balance' => 100000,
        'status' => 'open',
    ]);
});

function createReportPayment(
    $invoice,
    $shift,
    array $attributes = [],
): Payment {
    return $invoice->payments()->create(array_merge([
        'payment_number' => 'PAY-REPORT-' . strtoupper(uniqid()),
        'payment_method' => 'cash',
        'amount' => '100000.00',
        'status' => 'paid',
        'paid_at' => now()->subDays(2),
        'paid_by' => $shift->user_id,
        'cashier_shift_id' => $shift->id,
    ], $attributes));
}

test('financial report calculates gross receipts and net revenue', function () {
    createReportPayment($this->invoice, $this->closedShift, [
        'payment_number' => 'PAY-REPORT-PAID',
        'amount' => '100000.00',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.reports.financial'))
        ->assertOk()
        ->assertViewHas('grossReceipts', 100000.0)
        ->assertViewHas('totalRefunds', 0.0)
        ->assertViewHas('netRevenue', 100000.0)
        ->assertViewHas('totalTransactions', 1)
        ->assertViewHas('totalRefundTransactions', 0);
});

test('refunded payment remains in gross receipts and refund reduces net revenue', function () {
    createReportPayment($this->invoice, $this->closedShift, [
        'payment_number' => 'PAY-REPORT-REFUNDED',
        'amount' => '100000.00',
        'status' => 'cancelled',
        'refunded_at' => now()->subDay(),
        'refunded_by' => $this->admin->id,
        'refunded_amount' => '100000.00',
        'refund_reason' => 'Testing refund',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.reports.financial'))
        ->assertOk()
        ->assertViewHas('grossReceipts', 100000.0)
        ->assertViewHas('totalRefunds', 100000.0)
        ->assertViewHas('netRevenue', 0.0)
        ->assertViewHas('totalTransactions', 1)
        ->assertViewHas('totalRefundTransactions', 1);
});

test('refund is included according to refund date rather than payment date', function () {
    createReportPayment($this->invoice, $this->closedShift, [
        'payment_number' => 'PAY-REPORT-CROSS-DATE',
        'amount' => '100000.00',
        'paid_at' => now()->subDays(5),
        'status' => 'cancelled',
        'refunded_at' => now()->subDay(),
        'refunded_by' => $this->admin->id,
        'refunded_amount' => '100000.00',
        'refund_reason' => 'Cross date testing',
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.reports.financial', [
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->toDateString(),
        ]));

    $response->assertOk()
        ->assertViewHas('grossReceipts', 0.0)
        ->assertViewHas('totalRefunds', 100000.0)
        ->assertViewHas('netRevenue', -100000.0)
        ->assertViewHas('totalTransactions', 0)
        ->assertViewHas('totalRefundTransactions', 1);
});

test('financial report excludes transactions from open cashier shifts', function () {
    createReportPayment($this->invoice, $this->openShift, [
        'payment_number' => 'PAY-REPORT-OPEN-SHIFT',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.reports.financial'))
        ->assertOk()
        ->assertViewHas('grossReceipts', 0.0)
        ->assertViewHas('totalRefunds', 0.0)
        ->assertViewHas('netRevenue', 0.0)
        ->assertViewHas('totalTransactions', 0);
});

test('financial report rejects invalid date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.financial', [
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-10',
        ]))
        ->assertSessionHasErrors('end_date');
});

test('cashier cannot access financial report', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.financial'))
        ->assertForbidden();
});
