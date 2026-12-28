<?php

namespace App\Policies;

use App\Models\Queue;
use App\Models\User;

class QueuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function view(User $user, Queue $queue): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function call(User $user, Queue $queue): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function cancel(User $user, Queue $queue): bool
    {
        return $user->hasAnyRole(['admin', 'cashier']);
    }

    public function update(User $user, Queue $queue): bool
    {
        return false;
    }

    public function delete(User $user, Queue $queue): bool
    {
        return $user->hasRole('admin');
    }

    public function restore(User $user, Queue $queue): bool
    {
        return $user->hasRole('admin');
    }

    public function forceDelete(User $user, Queue $queue): bool
    {
        return $user->hasRole('admin');
    }

    public function viewTrash(User $user): bool
    {
        return $user->hasRole('admin');
    }
}
