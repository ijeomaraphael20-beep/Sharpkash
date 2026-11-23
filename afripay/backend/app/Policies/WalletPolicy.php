<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        return $user->id === $wallet->user_id || $user->is_admin;
    }

    public function transact(User $user, Wallet $wallet): bool
    {
        return $user->id === $wallet->user_id
            && $wallet->is_active
            && $user->status === 'active';
    }

    public function update(User $user, Wallet $wallet): bool
    {
        return $user->is_admin;
    }
}
