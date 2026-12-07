<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Controllers\Api\V1\CryptoController;
use App\Http\Controllers\Api\V1\FlightController;
use App\Http\Controllers\Api\V1\AirtimeController;
use App\Http\Controllers\Api\V1\DataController;
use App\Http\Controllers\Api\V1\BillController;
use App\Http\Controllers\Api\V1\KycController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ReferralController;
use App\Http\Controllers\Api\V1\SupportController;
use App\Http\Controllers\Api\V1\Webhooks\PaystackWebhookController;
use App\Http\Controllers\Api\V1\Webhooks\FlutterwaveWebhookController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\AdminUserController;
use App\Http\Controllers\Api\V1\Admin\AdminTransactionController;
use App\Http\Controllers\Api\V1\Admin\AdminKycController;
use App\Http\Controllers\Api\V1\Admin\AdminCryptoController;
use App\Http\Controllers\Api\V1\Admin\AdminFlightController;
use App\Http\Controllers\Api\V1\Admin\AdminSettingsController;

/*
|--------------------------------------------------------------------------
| API Routes - SharpKash v1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    Route::get('health', fn () => response()->json([
        'success'   => true,
        'status'    => 'healthy',
        'service'   => config('app.name', 'SharpKash'),
        'timestamp' => now()->toIso8601String(),
    ]));

    /*
    |--------------------------------------------------------------------------
    | Public Auth Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->middleware(['sanitize'])->group(function () {
        Route::post('register',                 [AuthController::class, 'register']);
        Route::post('login',                    [AuthController::class, 'login']);
        Route::post('forgot-password',          [AuthController::class, 'forgotPassword']);
        Route::post('reset-password',           [AuthController::class, 'resetPassword']);
        Route::get('verify-email/{id}/{hash}',  [AuthController::class, 'verifyEmail'])
            ->middleware(['signed'])->name('verification.verify');
    });

    /*
    |--------------------------------------------------------------------------
    | Public Catalog & Reference Endpoints
    |--------------------------------------------------------------------------
    */
    Route::get('banks',                 [BankController::class, 'listBanks']);
    Route::get('flights/airports',      [FlightController::class, 'airports']);
    Route::get('crypto/assets',         [CryptoController::class, 'assets']);
    Route::get('crypto/rates',          [CryptoController::class, 'rates']);
    Route::get('crypto/rates/{symbol}', [CryptoController::class, 'rate']);

    /*
    |--------------------------------------------------------------------------
    | Authenticated Routes (Sanctum)
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'sanitize', 'audit'])->group(function () {

        // Auth management
        Route::prefix('auth')->group(function () {
            Route::post('logout',              [AuthController::class, 'logout']);
            Route::get('me',                   [AuthController::class, 'me']);
            Route::post('refresh',             [AuthController::class, 'refresh']);
            Route::post('send-verification',   [AuthController::class, 'sendVerification']);
            Route::post('resend-verification', [AuthController::class, 'sendVerification']);
            Route::post('change-password',     [ProfileController::class, 'changePassword']);
            Route::post('2fa/enable',          [AuthController::class, 'enableTwoFactor']);
            Route::post('2fa/disable',         [AuthController::class, 'disableTwoFactor']);
        });

        // Customer Dashboard
        Route::get('dashboard', [DashboardController::class, 'index']);

        // Profile
        Route::prefix('profile')->group(function () {
            Route::get('/',                     [ProfileController::class, 'show']);
            Route::put('/',                     [ProfileController::class, 'update']);
            Route::put('notifications',         [ProfileController::class, 'updateNotificationPreferences']);
            Route::post('avatar',               [ProfileController::class, 'updateAvatar']);
            Route::put('password',              [ProfileController::class, 'changePassword']);
            Route::get('bank-accounts',         [ProfileController::class, 'bankAccounts']);
            Route::post('bank-accounts',        [ProfileController::class, 'addBankAccount']);
            Route::delete('bank-accounts/{id}', [ProfileController::class, 'removeBankAccount']);
        });

        // Bank Accounts & Bank Resolution
        Route::prefix('bank-accounts')->group(function () {
            Route::get('/',        [BankController::class, 'index']);
            Route::post('/',       [BankController::class, 'store']);
            Route::delete('{id}',  [BankController::class, 'destroy']);
        });
        Route::post('banks/verify-account', [BankController::class, 'verifyAccount']);

        // KYC
        Route::prefix('kyc')->group(function () {
            Route::get('status',           [KycController::class, 'status']);
            Route::post('submit',          [KycController::class, 'submit']);
            Route::post('upload-document', [KycController::class, 'uploadDocument']);
            Route::post('documents',       [KycController::class, 'uploadDocument']);
            Route::get('documents',        [KycController::class, 'documents']);
        });

        // Wallets (read-only views accessible immediately after registration; withdrawals/transfers require verified email + KYC)
        Route::prefix('wallets')->group(function () {
            Route::get('/',                      [WalletController::class, 'index']);
            Route::get('transactions',           [WalletController::class, 'transactions']);
            Route::get('statement',              [WalletController::class, 'statement']);
            Route::post('fund',                  [WalletController::class, 'fund'])->middleware(['verified', 'idempotency']);
            Route::post('withdraw',              [WalletController::class, 'withdraw'])->middleware(['verified', 'kyc:1', 'idempotency']);
            Route::post('transfer',              [WalletController::class, 'transfer'])->middleware(['verified', 'kyc:1', 'idempotency']);
            Route::get('{walletId}/balance',     [WalletController::class, 'balance']);
            Route::get('{currencyOrId}',         [WalletController::class, 'show']);
        });

        // Transactions (read-only history)
        Route::prefix('transactions')->group(function () {
            Route::get('/',              [TransactionController::class, 'index']);
            Route::get('stats/summary',  [TransactionController::class, 'summary']);
            Route::get('{reference}',    [TransactionController::class, 'show']);
        });

        // Crypto (read-only portfolio/orders accessible immediately; trades & withdrawals require verified email + KYC)
        Route::prefix('crypto')->group(function () {
            Route::get('orders',              [CryptoController::class, 'orders']);
            Route::get('orders/{reference}',  [CryptoController::class, 'order']);
            Route::get('portfolio',           [CryptoController::class, 'portfolio']);
            Route::get('deposit-address',     [CryptoController::class, 'depositAddress'])->middleware(['verified']);
            Route::post('deposit/address',    [CryptoController::class, 'depositAddress'])->middleware(['verified']);
            Route::post('buy',                [CryptoController::class, 'buy'])->middleware(['verified', 'kyc:1', 'idempotency']);
            Route::post('sell',               [CryptoController::class, 'sell'])->middleware(['verified', 'kyc:1', 'idempotency']);
            Route::post('withdraw',           [CryptoController::class, 'withdraw'])->middleware(['verified', 'kyc:1', 'idempotency']);
        });

        // Flights (search & bookings view accessible immediately; booking & cancellation require verified email + KYC)
        Route::prefix('flights')->group(function () {
            Route::post('search',                       [FlightController::class, 'search']);
            Route::get('bookings',                      [FlightController::class, 'bookings']);
            Route::get('bookings/{reference}',          [FlightController::class, 'booking']);
            Route::post('book',                         [FlightController::class, 'book'])->middleware(['verified', 'kyc:1', 'idempotency']);
            Route::post('bookings/{reference}/cancel',  [FlightController::class, 'cancel'])->middleware(['verified', 'kyc:1']);
        });

        // Airtime
        Route::prefix('airtime')->group(function () {
            Route::get('providers', [AirtimeController::class, 'providers']);
            Route::get('history',   [AirtimeController::class, 'history']);
            Route::post('purchase', [AirtimeController::class, 'purchase'])->middleware(['verified', 'kyc:1', 'idempotency']);
        });

        // Data
        Route::prefix('data')->group(function () {
            Route::get('providers',             [DataController::class, 'providers']);
            Route::get('packages',              [DataController::class, 'packages']);
            Route::get('packages/{providerId}', [DataController::class, 'providerPackages']);
            Route::get('history',               [DataController::class, 'history']);
            Route::post('purchase',             [DataController::class, 'purchase'])->middleware(['verified', 'kyc:1', 'idempotency']);
        });

        // Bills
        Route::prefix('bills')->group(function () {
            Route::get('categories',             [BillController::class, 'categories']);
            Route::get('providers',              [BillController::class, 'providers']);
            Route::get('providers/{categoryId}', [BillController::class, 'categoryProviders']);
            Route::get('packages',               [BillController::class, 'packages']);
            Route::post('validate',              [BillController::class, 'validateAccount']);
            Route::get('history',                [BillController::class, 'history']);
            Route::post('pay',                   [BillController::class, 'pay'])->middleware(['verified', 'kyc:1', 'idempotency']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/',             [NotificationController::class, 'index']);
            Route::post('{id}/read',    [NotificationController::class, 'markRead']);
            Route::post('read-all',     [NotificationController::class, 'markAllRead']);
            Route::get('unread-count',  [NotificationController::class, 'unreadCount']);
        });

        // Referrals
        Route::prefix('referrals')->group(function () {
            Route::get('/',      [ReferralController::class, 'index']);
            Route::get('stats',  [ReferralController::class, 'stats']);
            Route::get('link',   [ReferralController::class, 'link']);
            Route::post('claim', [ReferralController::class, 'claim'])->middleware(['verified', 'idempotency']);
        });

        // Support Tickets
        Route::prefix('support')->group(function () {
            Route::get('tickets',                [SupportController::class, 'index']);
            Route::post('tickets',               [SupportController::class, 'store']);
            Route::get('tickets/{id}',           [SupportController::class, 'show']);
            Route::post('tickets/{id}/reply',    [SupportController::class, 'reply']);
            Route::post('tickets/{id}/messages', [SupportController::class, 'reply']);
            Route::post('tickets/{id}/close',    [SupportController::class, 'close']);
        });

        /*
        |----------------------------------------------------------------------
        | Admin Routes
        |----------------------------------------------------------------------
        */
        Route::prefix('admin')->middleware(['admin'])->group(function () {
            Route::get('dashboard', [AdminDashboardController::class, 'index']);
            Route::get('stats',     [AdminDashboardController::class, 'stats']);
            Route::get('revenue',   [AdminDashboardController::class, 'revenue']);

            // Users
            Route::prefix('users')->group(function () {
                Route::get('/',                     [AdminUserController::class, 'index']);
                Route::get('{userId}',              [AdminUserController::class, 'show']);
                Route::put('{userId}/status',       [AdminUserController::class, 'updateStatus']);
                Route::post('{userId}/suspend',     [AdminUserController::class, 'suspend']);
                Route::post('{userId}/activate',    [AdminUserController::class, 'activate']);
                Route::get('{userId}/transactions', [AdminUserController::class, 'transactions']);
                Route::get('{userId}/wallets',      [AdminUserController::class, 'wallets']);
            });

            // Transactions
            Route::prefix('transactions')->group(function () {
                Route::get('/',                    [AdminTransactionController::class, 'index']);
                Route::get('{reference}',          [AdminTransactionController::class, 'show']);
                Route::post('{reference}/reverse', [AdminTransactionController::class, 'reverse']);
                Route::post('{reference}/flag',    [AdminTransactionController::class, 'flag']);
            });

            // KYC
            Route::prefix('kyc')->group(function () {
                Route::get('/',               [AdminKycController::class, 'queue']);
                Route::get('queue',           [AdminKycController::class, 'queue']);
                Route::get('{kycId}',         [AdminKycController::class, 'show']);
                Route::post('{kycId}/approve', [AdminKycController::class, 'approve']);
                Route::post('{kycId}/reject',  [AdminKycController::class, 'reject']);
            });

            // Crypto
            Route::prefix('crypto')->group(function () {
                Route::get('orders',                   [AdminCryptoController::class, 'orders']);
                Route::get('orders/{reference}',       [AdminCryptoController::class, 'order']);
                Route::post('orders/{reference}/settle', [AdminCryptoController::class, 'settle']);
            });

            // Flights
            Route::prefix('flights')->group(function () {
                Route::get('bookings',                     [AdminFlightController::class, 'bookings']);
                Route::get('bookings/{reference}',         [AdminFlightController::class, 'booking']);
                Route::post('bookings/{reference}/cancel', [AdminFlightController::class, 'cancel']);
            });

            // Settings
            Route::prefix('settings')->group(function () {
                Route::get('/',      [AdminSettingsController::class, 'index']);
                Route::post('/',     [AdminSettingsController::class, 'update']);
                Route::put('/',      [AdminSettingsController::class, 'update']);
                Route::get('{key}',  [AdminSettingsController::class, 'show']);
                Route::put('{key}',  [AdminSettingsController::class, 'updateKey']);
            });
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Webhook Routes (signature-verified inside controllers / middleware)
    |--------------------------------------------------------------------------
    */
    Route::prefix('webhooks')->group(function () {
        Route::post('paystack',    [PaystackWebhookController::class, 'handle']);
        Route::post('flutterwave', [FlutterwaveWebhookController::class, 'handle']);
    });
});
