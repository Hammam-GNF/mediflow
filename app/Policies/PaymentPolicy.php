<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewReceipt(User $user, Payment $payment): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasRole('cashier')
            && $payment->paid_by === $user->id;
    }
}
