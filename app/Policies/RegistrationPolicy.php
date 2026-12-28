<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function view(User $user, Registration $registration): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function update(User $user, Registration $registration): bool
    {
        if (! $user->hasRole('admin')) {
            return false;
        }

        if ($registration->status !== 'registered') {
            return false;
        }

        $queue = $registration->queue()
            ->first();

        if ($queue === null || $queue->status !== 'waiting') {
            return false;
        }

        if (
            $registration->medicalRecord()
                ->withTrashed()
                ->exists()
            || $registration->invoice()
                ->withTrashed()
                ->exists()
        ) {
            return false;
        }

        return true;
    }

    public function retrySatusehat(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Registration $registration): bool
    {
        if (
            ! $user->hasRole('admin')
            || $registration->status !== 'registered'
        ) {
            return false;
        }

        $queue = $registration->queue()->first();

        if ($queue === null || $queue->status !== 'waiting') {
            return false;
        }

        return ! $registration->medicalRecord()->withTrashed()->exists()
            && ! $registration->invoice()->withTrashed()->exists();
    }

    public function restore(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function forceDelete(User $user, Registration $registration): bool
    {
        if (! $user->hasRole('admin')) {
            return false;
        }

        return ! $registration->medicalRecord()->withTrashed()->exists()
            && ! $registration->invoice()->withTrashed()->exists();
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
