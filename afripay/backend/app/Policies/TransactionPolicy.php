<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id || $user->is_admin;
    }

    public function reverse(User $user, Transaction $transaction): bool
    {
        return $user->is_admin
            && ($user->hasRole('super_admin') || $user->hasRole('finance_admin') || $user->roles()->count() === 0);
    }

    public function flag(User $user, Transaction $transaction): bool
    {
        return $user->is_admin;
    }
}
