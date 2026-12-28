<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashierShiftController extends Controller
{
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $query = CashierShift::query()
            ->with('cashier');

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        $shifts = (clone $query)
            ->latest()
            ->paginate(15);

        $currentShift = CashierShift::query()
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->latest()
            ->first();

        $totalShifts = (clone $query)->count();

        $openShifts = (clone $query)
            ->where('status', 'open')
            ->count();

        $closedShifts = (clone $query)
            ->where('status', 'closed')
            ->count();

        $revenueQuery = DB::table('payments')
            ->join(
                'cashier_shifts',
                'cashier_shifts.id',
                '=',
                'payments.cashier_shift_id'
            )
            ->where(function ($paymentQuery) {
                $paymentQuery
                    ->where('payments.status', 'paid')
                    ->orWhereNotNull('payments.refunded_at');
            });

        if (! $isAdmin) {
            $revenueQuery->where(
                'cashier_shifts.user_id',
                $user->id
            );
        }

        $totalRevenue = $revenueQuery
            ->selectRaw(
                'COALESCE(SUM(payments.amount - COALESCE(payments.refunded_amount, 0)), 0) AS total'
            )
            ->value('total');

        return view('admin.cashier-shifts.index', [
            'currentShift' => $currentShift,
            'shifts' => $shifts,
            'totalShifts' => $totalShifts,
            'openShifts' => $openShifts,
            'closedShifts' => $closedShifts,
            'totalRevenue' => $totalRevenue,
        ]);
    }

    public function close(Request $request, CashierShift $cashierShift)
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->hasRole('admin')
                || $cashierShift->user_id === $user->id,
            403
        );

        $request->validate([
            'closing_balance' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use ($cashierShift, $request) {
            $shift = CashierShift::query()
                ->whereKey($cashierShift->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($shift->status !== 'open', 409, 'This shift is already closed.');

            $hasPendingPayments = $shift->payments()
                ->where('status', 'pending')
                ->exists();

            abort_if(
                $hasPendingPayments,
                409,
                'Cannot close this shift while pending payments still exist.'
            );

            $expectedBalance = $shift->expected_closing_balance;
            $actualBalance = (float) $request->input('closing_balance');

            $shift->update([
                'closing_balance' => $actualBalance,
                'difference_amount' => round(
                    $actualBalance - $expectedBalance,
                    2
                ),
                'closed_at' => now(),
                'status' => 'closed',
                'notes' => $request->input('notes') ?? $shift->notes,
            ]);
        });

        activity()
            ->causedBy($user)
            ->performedOn($cashierShift)
            ->event('cashier_shift_closed')
            ->log('Cashier shift closed');

        return back()->with(
            'success',
            'Cashier shift closed successfully.'
        );
    }

    public function open(Request $request)
    {
        $request->validate([
            'opening_balance' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $shift = DB::transaction(function () use ($user, $request) {
            // Serialize shift creation for this user.
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasOpenShift = CashierShift::query()
                ->where('user_id', $lockedUser->id)
                ->where('status', 'open')
                ->exists();

            if ($hasOpenShift) {
                return null;
            }

            return CashierShift::create([
                'user_id' => $lockedUser->id,
                'opened_at' => now(),
                'opening_balance' => $request->input('opening_balance'),
                'notes' => $request->input('notes'),
            ]);
        });

        if (! $shift) {
            return back()->withErrors([
                'shift' => 'You already have an open cashier shift.',
            ]);
        }

        activity()
            ->causedBy($user)
            ->performedOn($shift)
            ->event('cashier_shift_opened')
            ->log('Cashier shift opened');

        return back()->with(
            'success',
            'Cashier shift opened successfully.'
        );
    }

    public function show(CashierShift $cashierShift)
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless(
            $user->hasRole('admin')
                || $cashierShift->user_id === $user->id,
            403
        );

        $cashierShift->load([
            'cashier',
            'payments.invoice.registration.patient',
            'payments.refunder',
            'payments.confirmer',
        ]);

        return view(
            'admin.cashier-shifts.show',
            compact('cashierShift')
        );
    }
}
