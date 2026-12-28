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
        return $user->hasRole('admin');
    }

    public function retrySatusehat(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function restore(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function forceDelete(User $user, Registration $registration): bool
    {
        return $user->hasRole('admin');
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
