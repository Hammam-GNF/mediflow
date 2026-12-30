<?php

use App\Models\CashierShift;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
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

test('invoice management can search patient amount and payment status through datatables ajax', function () {
    $otherPatient = Patient::create([
        'medical_record_number' => 'RM-TEST-002',
        'name' => 'Pasien Lain',
        'gender' => 'female',
    ]);

    $otherRegistration = Registration::create([
        'registration_number' => 'REG-TEST-002',
        'patient_id' => $otherPatient->id,
        'doctor_id' => $this->invoice->registration->doctor_id,
        'polyclinic_id' => $this->invoice->registration->polyclinic_id,
        'registration_date' => now(),
        'status' => 'completed',
    ]);

    $otherInvoice = Invoice::create([
        'invoice_number' => 'INV-TEST-002',
        'registration_id' => $otherRegistration->id,
        'subtotal_amount' => 250000,
        'discount_amount' => 0,
        'tax_amount' => 0,
        'total_amount' => 250000,
        'status' => 'unpaid',
        'invoice_date' => now(),
    ]);

    Payment::create([
        'payment_number' => 'PAY-TEST-001',
        'invoice_id' => $this->invoice->id,
        'payment_method' => 'cash',
        'amount' => 100000,
        'paid_at' => now(),
        'status' => 'paid',
        'paid_by' => $this->cashier->id,
        'cashier_shift_id' => $this->shift->id,
    ]);

    Payment::create([
        'payment_number' => 'PAY-TEST-002',
        'invoice_id' => $otherInvoice->id,
        'payment_method' => 'transfer',
        'amount' => 250000,
        'paid_at' => now(),
        'status' => 'pending',
        'paid_by' => $this->cashier->id,
        'cashier_shift_id' => $this->shift->id,
    ]);

    $searchCases = [
        'patient_name' => 'Pasien Pengujian',
        'total_amount' => '100000',
        'payment_status' => 'paid',
    ];

    foreach ($searchCases as $columnName => $keyword) {
        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false'],
            ['data' => 'invoice_number', 'name' => 'invoice_number', 'searchable' => 'true'],
            ['data' => 'patient_name', 'name' => 'patient_name', 'searchable' => 'true'],
            ['data' => 'total_amount', 'name' => 'total_amount', 'searchable' => 'true'],
            ['data' => 'status', 'name' => 'status', 'searchable' => 'true'],
            ['data' => 'payment_status', 'name' => 'payment_status', 'searchable' => 'true'],
            ['data' => 'action', 'name' => 'action', 'searchable' => 'false'],
        ];

        foreach ($columns as $index => &$column) {
            $column['search'] = [
                'value' => $column['data'] === $columnName ? $keyword : '',
                'regex' => 'false',
            ];
        }
        unset($column);

        $response = $this->actingAs($this->admin)
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->getJson(route('admin.invoices.index', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => [
                    'value' => '',
                    'regex' => 'false',
                ],
                'columns' => $columns,
            ]));

        $response->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.invoice_number', 'INV-TEST-001');
    }
});
