<?php

namespace App\Policies;

use App\Models\CashierShift;
use App\Models\User;

class CashierShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function view(User $user, CashierShift $cashierShift): bool
    {
        return $user->hasRole('admin')
            || $cashierShift->user_id === $user->id;
    }

    public function open(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function close(User $user, CashierShift $cashierShift): bool
    {
        return $user->hasRole('admin')
            || $cashierShift->user_id === $user->id;
    }
}
