 <?php

use App\Exports\CashierShiftReportExport;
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

    $this->closedShift = CashierShift::create([
        'user_id' => $this->cashier->id,
        'opened_at' => now()->subDays(3),
        'closed_at' => now()->subDays(2),
        'opening_balance' => 100000,
        'closing_balance' => 200000,
        'status' => 'closed',
    ]);

    $this->openShift = CashierShift::create([
        'user_id' => $this->otherCashier->id,
        'opened_at' => now(),
        'opening_balance' => 50000,
        'status' => 'open',
    ]);
});

test('admin can view cashier shift report', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts'))
        ->assertOk()
        ->assertViewHas('totalShifts', 2)
        ->assertViewHas('openShifts', 1)
        ->assertViewHas('closedShifts', 1);
});

test('cashier can only view their own shifts in report', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.cashier-shifts'))
        ->assertOk()
        ->assertViewHas('totalShifts', 1)
        ->assertViewHas('shifts', function ($shifts) {
            return $shifts->every(
                fn ($shift) => $shift->user_id === $this->cashier->id
            );
        });
});

test('cashier cannot view another cashier shifts using filter', function () {
    $this->actingAs($this->cashier)
        ->get(route('admin.reports.cashier-shifts', [
            'cashier_id' => $this->otherCashier->id,
        ]))
        ->assertOk()
        ->assertViewHas('totalShifts', 0)
        ->assertViewHas('shifts', function ($shifts) {
            return $shifts->isEmpty();
        });
});

test('cashier shift report filters by cashier', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'cashier_id' => $this->cashier->id,
        ]))
        ->assertOk()
        ->assertViewHas('totalShifts', 1);
});

test('cashier shift report filters by status', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'status' => 'open',
        ]))
        ->assertOk()
        ->assertViewHas('totalShifts', 1)
        ->assertViewHas('openShifts', 1)
        ->assertViewHas('closedShifts', 0);
});

test('cashier shift report filters by date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'start_date' => now()->subDays(4)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
        ]))
        ->assertOk()
        ->assertViewHas('totalShifts', 1);
});

test('cashier shift report rejects invalid date range', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('end_date');
});

test('cashier shift report rejects invalid status', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'status' => 'pending',
        ]))
        ->assertSessionHasErrors('status');
});

test('cashier shift report rejects non cashier filter', function () {
    $doctor = User::factory()->create();
    $doctor->assignRole('doctor');

    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts', [
            'cashier_id' => $doctor->id,
        ]))
        ->assertSessionHasErrors('cashier_id');
});

test('admin can download cashier shift report pdf', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts.pdf.download'))
        ->assertOk()
        ->assertHeader(
            'content-disposition',
            'attachment; filename=cashier-shift-report.pdf'
        );
});

test('admin can export cashier shift report excel', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts.export'))
        ->assertOk()
        ->assertHeader(
            'content-disposition',
            'attachment; filename=cashier-shift-report.xlsx'
        );
});

test('pdf and excel accept the same filters', function () {
    $filters = [
        'cashier_id' => $this->cashier->id,
        'status' => 'closed',
    ];

    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts.pdf', $filters))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('admin.reports.cashier-shifts.export', $filters))
        ->assertOk();
});

test('open cashier shift export has empty closing balance and difference', function () {
    $export = new CashierShiftReportExport(
        collect([$this->openShift])
    );

    $row = $export->collection()->first();

    expect($row['status'])->toBe('OPEN')
        ->and($row['closing_balance'])->toBeNull()
        ->and($row['difference_amount'])->toBeNull();
});
