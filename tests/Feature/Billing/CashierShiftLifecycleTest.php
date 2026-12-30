<?php

use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Billing\CashierShiftService;
use App\Services\Billing\PaymentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');

    $this->otherCashier = User::factory()->create();
    $this->otherCashier->assignRole('cashier');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->service = app(CashierShiftService::class);

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Pengujian',
    ]);

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-SHIFT-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-SHIFT-001',
        'name' => 'Pasien Pengujian Shift',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-SHIFT-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-SHIFT-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 100000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 100000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);
});

test('cashier can open a shift', function () {
    $shift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
        'notes' => 'Modal awal kasir',
    ]);

    expect($shift)->toBeInstanceOf(CashierShift::class)
        ->and($shift->user_id)->toBe($this->cashier->id)
        ->and($shift->status)->toBe('open')
        ->and($shift->opening_balance)->toBe('100000.00')
        ->and($shift->notes)->toBe('Modal awal kasir');

    $this->assertDatabaseHas('cashier_shifts', [
        'id' => $shift->id,
        'user_id' => $this->cashier->id,
        'status' => 'open',
    ]);
});

test('cashier cannot open a second active shift', function () {
    $firstShift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    $secondShift = $this->service->open($this->cashier, [
        'opening_balance' => '50000.00',
    ]);

    expect($firstShift)->toBeInstanceOf(CashierShift::class)
        ->and($secondShift)->toBeNull();

    expect(
        CashierShift::query()
            ->where('user_id', $this->cashier->id)
            ->where('status', 'open')
            ->count()
    )->toBe(1);
});

test('cashier can close their shift with correct balance difference', function () {
    $shift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    $closedShift = $this->service->close($shift, [
        'closing_balance' => '125000.00',
        'notes' => 'Penutupan shift',
    ]);

    expect($closedShift->status)->toBe('closed')
        ->and($closedShift->closing_balance)->toBe('125000.00')
        ->and($closedShift->difference_amount)->toBe('25000.00')
        ->and($closedShift->closed_at)->not->toBeNull()
        ->and($closedShift->notes)->toBe('Penutupan shift');
});

test('shift cannot be closed while pending payments exist', function () {
    $shift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    $paymentService = app(PaymentService::class);

    $payment = $paymentService->create(
        $this->invoice,
        $this->cashier,
        [
            'payment_method' => 'transfer',
            'amount' => '100000.00',
            'payment_reference' => 'TRF-SHIFT-001',
        ],
    );

    expect($payment->status)->toBe('pending');

    expect(fn () => $this->service->close($shift, [
        'closing_balance' => '100000.00',
    ]))->toThrow(
        RuntimeException::class,
        'Cannot close this shift while pending payments still exist.'
    );

    expect($shift->fresh()->status)->toBe('open');
});

test('already closed shift cannot be closed again', function () {
    $shift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    $this->service->close($shift, [
        'closing_balance' => '100000.00',
    ]);

    expect(fn () => $this->service->close($shift, [
        'closing_balance' => '120000.00',
    ]))->toThrow(
        RuntimeException::class,
        'This shift is already closed.'
    );

    expect($shift->fresh()->closing_balance)->toBe('100000.00');
});

test('cashier can only view and close their own shift', function () {
    $ownShift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    $otherShift = $this->service->open($this->otherCashier, [
        'opening_balance' => '50000.00',
    ]);

    expect(Gate::forUser($this->cashier)->allows('view', $ownShift))
        ->toBeTrue()
        ->and(Gate::forUser($this->cashier)->allows('close', $ownShift))
        ->toBeTrue()
        ->and(Gate::forUser($this->cashier)->allows('view', $otherShift))
        ->toBeFalse()
        ->and(Gate::forUser($this->cashier)->allows('close', $otherShift))
        ->toBeFalse();
});

test('admin can view and close another cashier shift', function () {
    $shift = $this->service->open($this->cashier, [
        'opening_balance' => '100000.00',
    ]);

    expect(Gate::forUser($this->admin)->allows('view', $shift))
        ->toBeTrue()
        ->and(Gate::forUser($this->admin)->allows('close', $shift))
        ->toBeTrue();
});
