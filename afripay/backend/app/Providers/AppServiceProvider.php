<?php

namespace App\Providers;

use App\Events\DepositReceived;
use App\Events\TransactionCompleted;
use App\Events\TransactionFailed;
use App\Events\WithdrawalProcessed;
use App\Listeners\SendTransactionNotification;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Policies\TransactionPolicy;
use App\Policies\WalletPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Policies
        Gate::policy(Wallet::class, WalletPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);

        // Super admin bypasses authorization checks where appropriate
        Gate::before(function ($user, string $ability) {
            if ($user->is_admin && method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return true;
            }
            return null;
        });

        // Configure SPA password reset link (avoid requiring a Blade password.reset route)
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            $frontend = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
            return $frontend . '/reset-password?token=' . urlencode($token) . '&email=' . urlencode($notifiable->getEmailForPasswordReset());
        });

        // Register Events & Listeners
        Event::listen(TransactionCompleted::class, [SendTransactionNotification::class, 'handleCompleted']);
        Event::listen(TransactionFailed::class, [SendTransactionNotification::class, 'handleFailed']);
        Event::listen(DepositReceived::class, [SendTransactionNotification::class, 'handleDeposit']);
        Event::listen(WithdrawalProcessed::class, [SendTransactionNotification::class, 'handleWithdrawal']);
    }
}
