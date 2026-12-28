<?php

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Registration;
use App\Models\User;
use App\Services\Billing\InvoiceService;

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $polyclinic = Polyclinic::create([
        'name' => 'Poli Pengujian',
    ]);

    $doctorUser = User::factory()->create();
    $doctorUser->assignRole('doctor');

    $doctor = Doctor::create([
        'user_id' => $doctorUser->id,
        'polyclinic_id' => $polyclinic->id,
        'doctor_code' => 'DOC-INVOICE-001',
    ]);

    $patient = Patient::create([
        'medical_record_number' => 'RM-INVOICE-001',
        'name' => 'Pasien Pengujian Invoice',
        'gender' => 'male',
    ]);

    $registration = Registration::create([
        'registration_number' => 'REG-INVOICE-001',
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'polyclinic_id' => $polyclinic->id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $this->invoice = Invoice::create([
        'invoice_number' => 'INV-INVOICE-001',
        'registration_id' => $registration->id,
        'subtotal_amount' => 0,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 0,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    $this->service = app(InvoiceService::class);
});

test('adding invoice item recalculates subtotal and total', function () {
    $item = $this->service->addItem($this->invoice, [
        'item_name' => 'Konsultasi Dokter',
        'quantity' => '2',
        'unit_price' => '50000',
    ]);

    expect($item->subtotal)->toBe('100000.00')
        ->and($this->invoice->fresh()->subtotal_amount)->toBe('100000.00')
        ->and($this->invoice->fresh()->total_amount)->toBe('100000.00');
});

test('invoice item supports fractional quantity', function () {
    $item = $this->service->addItem($this->invoice, [
        'item_name' => 'Obat Cair',
        'quantity' => '1.500',
        'unit_price' => '10000',
    ]);

    expect($item->quantity)->toBe('1.500')
        ->and($item->subtotal)->toBe('15000.00')
        ->and($this->invoice->fresh()->total_amount)->toBe('15000.00');
});

test('updating invoice item recalculates invoice totals', function () {
    $item = $this->service->addItem($this->invoice, [
        'item_name' => 'Konsultasi',
        'quantity' => '1',
        'unit_price' => '50000',
    ]);

    $updated = $this->service->updateItem(
        $this->invoice,
        $item->id,
        [
            'item_name' => 'Konsultasi Lanjutan',
            'quantity' => '2',
            'unit_price' => '75000',
        ],
    );

    expect($updated->item_name)->toBe('Konsultasi Lanjutan')
        ->and($updated->subtotal)->toBe('150000.00')
        ->and($this->invoice->fresh()->total_amount)->toBe('150000.00');
});

test('removing invoice item recalculates invoice totals', function () {
    $first = $this->service->addItem($this->invoice, [
        'item_name' => 'Konsultasi',
        'quantity' => '1',
        'unit_price' => '50000',
    ]);

    $this->service->addItem($this->invoice, [
        'item_name' => 'Obat',
        'quantity' => '1',
        'unit_price' => '25000',
    ]);

    $this->service->removeItem($this->invoice, $first->id);

    expect($this->invoice->fresh()->subtotal_amount)->toBe('25000.00')
        ->and($this->invoice->fresh()->total_amount)->toBe('25000.00')
        ->and($this->invoice->items()->count())->toBe(1);
});

test('discount and tax recalculate invoice total correctly', function () {
    $this->service->addItem($this->invoice, [
        'item_name' => 'Layanan Klinik',
        'quantity' => '2',
        'unit_price' => '50000',
    ]);

    $this->service->updateDiscount($this->invoice, '10000');
    $updated = $this->service->updateTax($this->invoice, '5000');

    expect($updated->subtotal_amount)->toBe('100000.00')
        ->and($updated->discount_amount)->toBe('10000.00')
        ->and($updated->tax_amount)->toBe('5000.00')
        ->and($updated->total_amount)->toBe('95000.00');
});

test('discount cannot exceed invoice subtotal', function () {
    $this->service->addItem($this->invoice, [
        'item_name' => 'Konsultasi',
        'quantity' => '1',
        'unit_price' => '50000',
    ]);

    expect(fn () => $this->service->updateDiscount(
        $this->invoice,
        '60000',
    ))->toThrow(InvalidArgumentException::class);

    expect($this->invoice->fresh()->discount_amount)->toBe('0.00')
        ->and($this->invoice->fresh()->total_amount)->toBe('50000.00');
});

test('negative tax is rejected', function () {
    expect(fn () => $this->service->updateTax(
        $this->invoice,
        '-1000',
    ))->toThrow(InvalidArgumentException::class);
});

test('invoice cannot be cancelled after payment', function () {
    $this->invoice->update([
        'status' => 'paid',
    ]);

    expect(fn () => $this->service->cancel($this->invoice))
        ->toThrow(RuntimeException::class);

    expect($this->invoice->fresh()->status)->toBe('paid');
});

test('invoice cannot be edited after a payment has been refunded', function () {
    $this->invoice->payments()->create([
        'payment_number' => 'PAY-INVOICE-TEST-001',
        'payment_method' => 'cash',
        'amount' => '50000.00',
        'status' => 'cancelled',
        'paid_at' => now(),
        'refunded_at' => now(),
        'refunded_amount' => '50000.00',
        'refund_reason' => 'Full payment refund',
    ]);

    expect(fn () => $this->service->addItem($this->invoice, [
        'item_name' => 'Item Baru',
        'quantity' => '1',
        'unit_price' => '10000',
    ]))->toThrow(RuntimeException::class);

    expect($this->invoice->items()->count())->toBe(0);
});

test('invoice can be cancelled while still editable', function () {
    $cancelled = $this->service->cancel($this->invoice);

    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->isEditable())->toBeFalse();
});
