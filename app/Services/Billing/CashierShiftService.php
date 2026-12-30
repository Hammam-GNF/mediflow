<?php

namespace App\Services\Billing;

use App\Models\CashierShift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashierShiftService
{
    public function open(User $cashier, array $data): ?CashierShift
    {
        return DB::transaction(function () use ($cashier, $data) {
            // Serialize shift creation for this user.
            $lockedUser = User::query()
                ->whereKey($cashier->id)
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
                'opening_balance' => $data['opening_balance'],
                'status' => 'open',
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function close(
        CashierShift $cashierShift,
        array $data,
    ): CashierShift {
        return DB::transaction(function () use ($cashierShift, $data) {
            $shift = CashierShift::query()
                ->whereKey($cashierShift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($shift->status !== 'open') {
                throw new RuntimeException(
                    'This shift is already closed.'
                );
            }

            $hasPendingPayments = $shift->payments()
                ->where('status', 'pending')
                ->exists();

            if ($hasPendingPayments) {
                throw new RuntimeException(
                    'Cannot close this shift while pending payments still exist.'
                );
            }

            $expectedBalance = $shift->expected_closing_balance;
            $actualBalance = (float) $data['closing_balance'];

            $shift->update([
                'closing_balance' => $actualBalance,
                'difference_amount' => round(
                    $actualBalance - $expectedBalance,
                    2
                ),
                'closed_at' => now(),
                'status' => 'closed',
                'notes' => $data['notes'] ?? $shift->notes,
            ]);

            return $shift->refresh();
        });
    }
}
