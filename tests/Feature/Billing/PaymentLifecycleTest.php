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

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Pengujian',
    ]);

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-TEST-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-TEST-001',
        'name' => 'Pasien Pengujian',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-TEST-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-TEST-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 100000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 100000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $this->shift = CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now(),
        'opening_balance' => 100000,
        'status' => 'open',
    ]);

    $this->service = app(PaymentService::class);
});

test('cash payment immediately pays invoice', function () {
    $payment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'cash',
            'amount' => '100000.00',
        ],
    );

    expect($payment->status)->toBe('paid')
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->cashier_shift_id)->toBe($this->shift->id);

    expect($this->invoice->fresh()->status)->toBe('paid');
});

test('transfer payment remains pending until approved', function () {
    $payment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'transfer',
            'amount' => '100000.00',
            'payment_reference' => 'TRF-TEST-001',
        ],
    );

    expect($payment->status)->toBe('pending')
        ->and($payment->paid_at)->toBeNull();

    expect($this->invoice->fresh()->status)->toBe('unpaid');

    $approved = $this->service->approve(
        $payment,
        $this->admin,
    );

    expect($approved->status)->toBe('paid')
        ->and($approved->paid_at)->not->toBeNull()
        ->and($approved->confirmed_by)->toBe($this->admin->id);

    expect($this->invoice->fresh()->status)->toBe('paid');
});

test('pending payment can be rejected', function () {
    $payment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'qris',
            'amount' => '100000.00',
        ],
    );

    $rejected = $this->service->reject(
        $payment,
        $this->admin,
    );

    expect($rejected->status)->toBe('failed')
        ->and($rejected->confirmed_by)->toBe($this->admin->id);

    expect($this->invoice->fresh()->status)->toBe('unpaid');
});

test('refunded payment remains in history and invoice can be paid again', function () {
    $firstPayment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'cash',
            'amount' => '100000.00',
        ],
    );

    $refunded = $this->service->refund(
        $firstPayment,
        $this->admin,
    );

    expect($refunded->status)->toBe('cancelled')
        ->and($refunded->isRefunded())->toBeTrue()
        ->and($refunded->refunded_amount)->toBe('100000.00');

    expect($this->invoice->fresh()->status)->toBe('unpaid')
        ->and($this->invoice->fresh()->isPayable())->toBeTrue()
        ->and($this->invoice->fresh()->isEditable())->toBeFalse();

    $secondPayment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'transfer',
            'amount' => '100000.00',
        ],
    );

    expect($secondPayment->id)->not->toBe($firstPayment->id)
        ->and($secondPayment->status)->toBe('pending');

    expect($this->invoice->payments()->count())->toBe(2);

    $this->assertDatabaseHas('payments', [
        'id' => $firstPayment->id,
        'status' => 'cancelled',
    ]);

    $this->assertDatabaseHas('payments', [
        'id' => $secondPayment->id,
        'status' => 'pending',
    ]);
});

test('payment cannot be created without an open cashier shift', function () {
    $this->shift->update([
        'status' => 'closed',
        'closed_at' => now(),
    ]);

    expect(fn () => $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'cash',
            'amount' => '100000.00',
        ],
    ))->toThrow(RuntimeException::class);

    expect($this->invoice->payments()->count())->toBe(0);
});

test('payment amount must exactly match invoice total', function () {
    expect(fn () => $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'cash',
            'amount' => '90000.00',
        ],
    ))->toThrow(InvalidArgumentException::class);

    expect($this->invoice->payments()->count())->toBe(0);
});

test('invoice cannot receive another payment while a payment is pending', function () {
    $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'transfer',
            'amount' => '100000.00',
        ],
    );

    expect(fn () => $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'qris',
            'amount' => '100000.00',
        ],
    ))->toThrow(RuntimeException::class);

    expect($this->invoice->payments()->count())->toBe(1);
});

test('payment cannot be approved after its cashier shift is closed', function () {
    $payment = $this->service->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'transfer',
            'amount' => '100000.00',
        ],
    );

    $this->shift->update([
        'status' => 'closed',
        'closed_at' => now(),
    ]);

    expect(fn () => $this->service->approve(
        $payment,
        $this->admin,
    ))->toThrow(RuntimeException::class);

    expect($payment->fresh()->status)->toBe('pending')
        ->and($this->invoice->fresh()->status)->toBe('unpaid');
});
