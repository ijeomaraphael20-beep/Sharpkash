# AfriPay Developer Guide

## Table of Contents
1. [Codebase Structure](#1-codebase-structure)
2. [Backend Architecture](#2-backend-architecture)
3. [Frontend Architecture](#3-frontend-architecture)
4. [Database Schema Overview](#4-database-schema-overview)
5. [Adding New Payment Providers](#5-adding-new-payment-providers)
6. [Adding New Countries & Telecom Networks](#6-adding-new-countries--telecom-networks)
7. [Financial Transaction Flow Diagrams](#7-financial-transaction-flow-diagrams)
8. [Security Implementation Notes](#8-security-implementation-notes)
9. [Testing Guide](#9-testing-guide)

---

## 1. Codebase Structure

```text
afripay/
├── backend/                          # Laravel 10 REST API (PHP 8.2)
│   ├── app/
│   │   ├── Console/                  # Artisan commands & Kernel scheduler
│   │   ├── Events/                   # Domain events (TransactionCompleted, etc.)
│   │   ├── Exceptions/               # Custom API exception handler & domain errors
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/   # Versioned REST controllers
│   │   │   │   ├── Auth/             # AuthController, ProfileController
│   │   │   │   ├── Admin/            # Admin dashboard, users, KYC, crypto, settings
│   │   │   │   └── ...               # Wallet, Crypto, Flight, Airtime, Data, Bill, KYC, Support
│   │   │   ├── Middleware/           # EnsureEmailVerified, EnsureKycLevel, IdempotencyMiddleware, AuditLogger, AdminMiddleware
│   │   │   ├── Requests/             # FormRequest validation classes
│   │   │   └── Resources/            # Eloquent API Resources for consistent JSON formatting
│   │   ├── Jobs/                     # Queued jobs (webhooks, settlements, rate syncs)
│   │   ├── Listeners/                # Event listeners (SendTransactionNotification, etc.)
│   │   ├── Models/                   # Eloquent models for all 48 domain tables
│   │   ├── Notifications/            # Mail + database notifications
│   │   ├── Policies/                 # Authorization policies (WalletPolicy, TransactionPolicy)
│   │   ├── Repositories/             # Data access abstractions (when complex queries are isolated)
│   │   └── Services/                 # Core business logic & provider adapters
│   │       ├── LedgerService.php     # Double-entry accounting engine
│   │       ├── WalletService.php     # Wallet locking, funding, withdrawals, P2P transfers
│   │       ├── TransactionService.php# Transaction lifecycle state machine
│   │       ├── Payments/             # PaymentProviderInterface + Paystack/Flutterwave adapters
│   │       ├── Crypto/               # CryptoService, CryptoRateService, Custody adapters
│   │       ├── Flights/              # FlightProviderInterface + MockFlightAdapter / DuffelAdapter
│   │       ├── Vtu/                  # VtuProviderInterface + MockVtuAdapter / VtuNgAdapter / ReloadlyAdapter
│   │       ├── Bills/                # BillProviderInterface + BillService
│   │       └── Kyc/                  # KycService (BVN, NIN, document verification)
│   ├── config/                       # Laravel & AfriPay service configs (services.php, afripay.php)
│   ├── database/
│   │   ├── factories/                # Model factories for tests
│   │   ├── migrations/               # 48 relational migrations
│   │   └── seeders/                  # Roles, countries, currencies, providers, default admin
│   ├── routes/
│   │   └── api.php                   # Versioned /api/v1/* routes
│   └── tests/
│       ├── Feature/                  # HTTP & database integration tests
│       └── Unit/                     # Pure service & ledger unit tests
│
├── frontend/                         # React 18 + TypeScript + Vite SPA
│   ├── src/
│   │   ├── api/                      # Axios instance, interceptors, typed endpoint modules
│   │   ├── assets/                   # Static images, logos, icons
│   │   ├── components/               # Reusable UI primitives & feature widgets
│   │   │   ├── ui/                   # Base components (Button, Input, Modal, Table, Badge)
│   │   │   ├── layout/               # AppShell, Sidebar, Topbar, AdminLayout
│   │   │   └── ...                   # WalletCard, TransactionTable, KycBadge
│   │   ├── hooks/                    # Custom hooks (useAuth, useWallets, useCryptoRates, useDebounce)
│   │   ├── pages/                    # Route-level screens (Dashboard, Wallets, Crypto, Flights, Bills, Admin/*)
│   │   ├── store/                    # Zustand stores (authStore, uiStore, notificationStore)
│   │   ├── types/                    # TypeScript interfaces matching API.md contracts
│   │   ├── utils/                    # Currency formatting, date helpers, validators
│   │   ├── App.tsx                   # Route definitions & ProtectedRoute / AdminRoute guards
│   │   └── main.tsx                  # React Query provider & app bootstrap
│   └── tests/                        # Vitest unit & component tests
│
├── deployment/                       # Docker Compose, Nginx, PHP-FPM, Supervisor, .env.example
└── documentation/                    # Architecture, API, Deployment, Admin & Integration docs
```

---

## 2. Backend Architecture

AfriPay uses a **layered Service-Oriented Architecture** inside Laravel to keep controllers thin and financial logic strictly testable, transactional, and auditable.

### Request Lifecycle

```text
HTTP Request
  → Nginx (TLS, rate limiting, security headers)
  → Laravel Router (/api/v1/*)
  → Middleware Pipeline:
       1. auth:sanctum         (Token verification)
       2. EnsureEmailVerified  (Blocks unverified accounts on money movement)
       3. EnsureKycLevel:1     (Enforces tier limits)
       4. IdempotencyMiddleware(Prevents double-spend on retries)
       5. AuditLogger          (Records actor, IP, payload hash, outcome)
  → FormRequest Validation     (Strict schema & business rule validation)
  → Controller                 (Translates HTTP → Service DTO, returns API Resource)
  → Service Layer              (DB::transaction, row-level locking, LedgerService)
  → Events & Queued Listeners  (Notifications, webhooks, referral evaluation)
```

### Core Services

1. **`LedgerService` (Double-Entry Accounting)**
   - Never updates a balance arbitrarily. Every balance mutation posts balanced **debit** and **credit** entries into `ledger_entries` referencing `ledger_accounts`.
   - Uses pessimistic row-level locks (`lockForUpdate()`) ordered deterministically by `ledger_account.id` to eliminate race conditions and deadlocks.
   - Guarantees the accounting invariant: `SUM(debits) == SUM(credits)` per transaction reference.

2. **`WalletService`**
   - Wraps `LedgerService` for user-facing operations: `fund()`, `withdraw()`, `transfer()`, `lock()`, and `unlock()`.
   - Enforces daily/monthly/single-transaction KYC tier limits before posting entries.
   - Supports hold/escrow flows (e.g., placing funds into a pending withdrawal or flight booking hold account until external settlement completes).

3. **`TransactionService`**
   - Owns the canonical `transactions` state machine:
     `pending` → `processing` → `completed` | `failed` | `reversed`.
   - Calculates platform fees via `transaction_fees` rules and dispatches domain events (`TransactionCompleted`, `TransactionFailed`, `DepositReceived`, `WithdrawalProcessed`).

4. **Repository Pattern**
   - Standard CRUD uses Eloquent directly in Services.
   - Complex read aggregations (reconciliation reports, multi-currency balances, admin analytics, ledger trial balance queries) are encapsulated in `app/Repositories/` so query optimization and caching remain decoupled from business orchestration.

5. **Events & Queued Jobs**
   - Financial side effects (emails, push/database notifications, referral reward attribution, outbound webhooks) run asynchronously on Redis queues (`transactions`, `notifications`, `webhooks`, `default`).
   - Listeners dispatch only **after** the database transaction commits (`ShouldHandleEventsAfterCommit` / `afterCommit()`), preventing phantom notifications if a transaction rolls back.

---

## 3. Frontend Architecture

The frontend is a TypeScript Single Page Application built with **React 18 + Vite 5**.

### Key Architectural Layers

1. **API Layer (`src/api/`)**
   - `client.ts`: Centralized Axios instance configured with `VITE_API_URL`, JSON headers, and a request interceptor that attaches `Authorization: Bearer <token>` from `authStore`.
   - Response interceptor handles `401 Unauthorized` (clears session and redirects to `/login`), `422 Validation Error` (maps field errors directly to React Hook Form), and `429 Too Many Requests` (surfaces retry toast).
   - Feature modules (`auth.api.ts`, `wallet.api.ts`, `crypto.api.ts`, `flight.api.ts`, `bills.api.ts`, `admin.api.ts`) expose strongly typed async functions.
   - Mutating financial requests automatically attach a UUID v4 `Idempotency-Key` header (persisted across retry attempts of the same form submission).

2. **Server State vs. Client State**
   - **React Query (`@tanstack/react-query`)** manages all server state: wallet balances, transaction history, crypto rates (auto-polled every 30s), flight search results, notifications, and admin tables. Mutations invalidate relevant query keys (`['wallets']`, `['transactions']`).
   - **Zustand (`src/store/`)** manages lightweight client state: authenticated user/token, active currency selector, sidebar collapse state, and toast queue.

3. **Custom Hooks (`src/hooks/`)**
   - Domain hooks wrap React Query (`useWalletBalance`, `useTransactions`, `useCryptoRates`, `useKycStatus`) so UI components remain purely presentational.

4. **Routing & Access Guards (`src/App.tsx`)**
   - `ProtectedRoute`: Requires valid token; redirects unverified users to email verification prompts.
   - `KycGate`: Conditionally prompts users to upgrade KYC tier before accessing withdrawals or crypto trading.
   - `AdminRoute`: Verifies `user.roles` includes `admin` / `super_admin` / `compliance_officer` / `support_agent` before rendering `/admin/*`.

---

## 4. Database Schema Overview

AfriPay uses **48 normalized MySQL 8.0 InnoDB tables** grouped into 9 domains:

| Domain | Tables | Purpose |
|---|---|---|
| **Identity & Access** | `users`, `user_profiles`, `roles`, `permissions`, `role_user`, `user_documents`, `kyc_verifications` | Accounts, RBAC, KYC tiers (0–3), BVN/NIN & ID document storage |
| **Wallets & Double-Entry Ledger** | `wallets`, `wallet_accounts`, `ledger_accounts`, `ledger_entries`, `transactions`, `transaction_fees` | Multi-currency balances, virtual accounts, immutable double-entry ledger, fee breakdown |
| **Fiat Rails & Banks** | `deposits`, `withdrawals`, `bank_accounts`, `bank_transfers`, `payment_providers`, `payment_methods` | Paystack/Flutterwave deposits, verified bank accounts, payouts |
| **Crypto** | `crypto_assets`, `crypto_rates`, `crypto_orders`, `crypto_deposits`, `crypto_withdrawals`, `blockchain_transactions` | BTC/ETH/USDT assets, live buy/sell spreads, orders, on-chain deposit/withdrawal tracking |
| **Flights** | `flight_searches`, `flight_bookings`, `flight_passengers`, `flight_payments` | Cached flight search quotes, PNRs, passenger manifests, ticket settlement |
| **Telecom (VTU)** | `telecom_providers`, `airtime_purchases`, `data_providers` / `data_packages`, `data_purchases` | Pan-African airtime and data bundle catalog & fulfillment |
| **Bill Payments** | `bill_categories`, `bill_providers`, `bill_payments` | Electricity, Cable TV, Internet validation & token delivery |
| **Engagement & Support** | `referrals`, `referral_rewards`, `notifications`, `support_tickets`, `support_messages` | Referral attribution, multi-channel alerts, helpdesk threads |
| **Operations & Reference** | `audit_logs`, `webhook_events`, `reconciliation_records`, `platform_settings`, `countries`, `currencies`, `exchange_rates` | Immutable compliance logs, webhook deduplication, daily reconciliation, FX rates |

### Financial Precision Standards
- Fiat monetary columns use `DECIMAL(20, 4)` (displayed to 2 decimal places).
- Crypto quantities use `DECIMAL(28, 8)` (satoshi/gwei precision).
- Exchange rates use `DECIMAL(20, 8)`.
- Never use `FLOAT` or `DOUBLE` for money. Always perform arithmetic in PHP using `bcmath` (`bcadd`, `bcsub`, `bcmul`, `bcdiv`, `bccomp`).

---

## 5. Adding New Payment Providers

AfriPay integrates external providers through the **Adapter Pattern** so core services never couple directly to vendor SDKs.

### Step 1: Implement `PaymentProviderInterface`

Create `app/Services/Payments/Adapters/MpesaAdapter.php`:

```php
<?php

namespace App\Services\Payments\Adapters;

use App\Services\Payments\Contracts\PaymentProviderInterface;
use App\Services\Payments\DTOs\InitializePaymentDTO;
use App\Services\Payments\DTOs\PaymentSessionResult;
use App\Services\Payments\DTOs\TransferRequestDTO;
use App\Services\Payments\DTOs\TransferResult;
use App\Services\Payments\DTOs\VerificationResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MpesaAdapter implements PaymentProviderInterface
{
    public function __construct(
        private readonly string $consumerKey,
        private readonly string $consumerSecret,
        private readonly string $baseUrl,
        private readonly string $webhookSecret,
    ) {}

    public function getCode(): string
    {
        return 'mpesa';
    }

    public function initializeDeposit(InitializePaymentDTO $dto): PaymentSessionResult
    {
        $token = $this->authenticate();

        $response = Http::withToken($token)
            ->timeout(30)
            ->retry(2, 500)
            ->post("{$this->baseUrl}/mpesa/stkpush/v1/processrequest", [
                'Amount' => (int) round((float) $dto->amount),
                'PartyA' => $dto->phone,
                'AccountReference' => $dto->reference,
                'CallBackURL' => config('app.url') . '/api/v1/webhooks/mpesa',
            ])
            ->throw()
            ->json();

        return new PaymentSessionResult(
            reference: $dto->reference,
            providerReference: $response['CheckoutRequestID'],
            paymentUrl: null,
            status: 'pending',
            raw: $response,
        );
    }

    public function verifyTransaction(string $reference): VerificationResult
    {
        // Query provider status endpoint and map to standardized status
        // ('completed' | 'pending' | 'failed')
    }

    public function initiateTransfer(TransferRequestDTO $dto): TransferResult
    {
        // Execute B2C disbursement
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $signature = $request->header('X-Mpesa-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $this->webhookSecret);

        return hash_equals($expected, $signature);
    }
}
```

### Step 2: Register in `PaymentProviderFactory` & `AppServiceProvider`

1. Add configuration keys to `config/services.php` and `.env.example`.
2. Bind the adapter in `app/Services/Payments/PaymentProviderFactory.php`:
   ```php
   return match ($providerCode) {
       'paystack'    => app(PaystackAdapter::class),
       'flutterwave' => app(FlutterwaveAdapter::class),
       'mpesa'       => app(MpesaAdapter::class),
       'mock'        => app(MockPaymentAdapter::class),
       default       => throw new UnsupportedProviderException($providerCode),
   };
   ```
3. Add a record to the `payment_providers` table via a new migration or seeder (with `supported_countries` and `supported_currencies` JSON).
4. Add a webhook route `POST /api/v1/webhooks/mpesa` pointing to `WebhookController@handle`, which logs the raw payload in `webhook_events` (deduplicated by `provider_event_id`) and dispatches a queued job.
5. Write contract tests using `Http::fake()` verifying deposit initialization, verification, failure handling, and webhook signature rejection.

The exact same interface/adapter pattern applies to:
- `FlightProviderInterface` (`app/Services/Flights/`)
- `VtuProviderInterface` (`app/Services/Vtu/`)
- `BillProviderInterface` (`app/Services/Bills/`)
- `KycProviderInterface` (`app/Services/Kyc/`)
- `CryptoCustodyInterface` (`app/Services/Crypto/`)

---

## 6. Adding New Countries & Telecom Networks

### Adding a New Country (e.g., Senegal — `SN`, `XOF`)

1. **Seed Country & Currency**:
   Create a new migration or update seeders to insert:
   - `countries`: `code='SN'`, `name='Senegal'`, `dial_code='+221'`, `currency_code='XOF'`, `is_active=true`.
   - `currencies`: `code='XOF'`, `name='West African CFA Franc'`, `symbol='CFA'`, `decimal_places=0`, `is_active=true`.
   - `exchange_rates`: Seed base FX pairs (`XOF/USD`, `XOF/NGN`).
2. **Environment & Platform Settings**:
   Add `SN` to `PLATFORM_SUPPORTED_COUNTRIES` in `.env` and `platform_settings`.
3. **KYC Rules**:
   Add country-specific ID types (e.g., `cni_senegal`) in `config/kyc.php` and map them in `KycService`.
4. **Payment Rails**:
   Attach supported `payment_providers` (e.g., Flutterwave XOF / Orange Money / Wave) for `SN`.
5. **Validation & Frontend**:
   Update phone validation regexes (E.164 `+221...`) and add the country entry in `frontend/src/utils/countries.ts`.

### Adding a New Telecom Network (Airtime & Data)

1. Insert into `telecom_providers`:
   ```php
   TelecomProvider::updateOrCreate(
       ['code' => 'safaricom-ke'],
       [
           'name' => 'Safaricom Kenya',
           'country_code' => 'KE',
           'currency_code' => 'KES',
           'logo_url' => 'https://cdn.afripay.com/telecoms/safaricom.png',
           'supports_airtime' => true,
           'supports_data' => true,
           'provider_mapping' => ['reloadly' => 238, 'vtu_ng' => null],
           'is_active' => true,
       ]
   );
   ```
2. Populate `data_packages` linked to `telecom_provider_id` with provider SKUs, data volume (`data_mb`), validity (`validity_days`), and sell price.
3. Verify `GET /api/v1/airtime/providers?country=KE` and `GET /api/v1/data/packages?provider_code=safaricom-ke`.

---

## 7. Financial Transaction Flow Diagrams

### 7.1 Wallet Deposit (Paystack / Flutterwave)

```text
User / SPA                 AfriPay API               Payment Provider          Queue Worker / Ledger
    │                           │                            │                           │
    ├─ POST /wallets/fund ─────►│                            │                           │
    │                           ├─ Create txn (pending)      │                           │
    │                           ├─ Initialize checkout ─────►│                           │
    │                           │◄─ checkout_url + ref ──────┤                           │
    │◄─ 200 { payment_url } ────┤                            │                           │
    │                           │                            │                           │
    ├─ Completes card/bank pay ─┼───────────────────────────►│                           │
    │                           │                            │                           │
    │                           │◄─ POST /webhooks/{prov} ───┤ (HMAC verified)           │
    │                           ├─ Store webhook_events      │                           │
    │                           ├─ Dispatch ProcessDeposit ──┼──────────────────────────►│
    │                           │◄─ 200 OK ──────────────────┤                           │
    │                           │                            │        DB::transaction:   │
    │                           │                            │        1. Verify w/ API   │
    │                           │                            │        2. Lock accounts   │
    │                           │                            │        3. DEBIT Clearing  │
    │                           │                            │        4. CREDIT User     │
    │                           │                            │        5. txn = completed │
    │                           │                            │        6. Emit Event      │
    │◄──────────────────────────┴─── Notification (Email/DB) ┴───────────────────────────┤
```

### 7.2 Bank Withdrawal with Hold & Settlement

```text
User / SPA                 AfriPay API (DB Txn 1)        Queue Worker              Bank / Provider
    │                           │                             │                          │
    ├─ POST /wallets/withdraw ─►│                             │                          │
    │  (Idempotency-Key)        ├─ Check KYC & limits         │                          │
    │                           ├─ Lock User Wallet           │                          │
    │                           ├─ DEBIT User Wallet (amt+fee)│                          │
    │                           ├─ CREDIT Withdrawal Escrow   │                          │
    │                           ├─ CREDIT Fee Revenue         │                          │
    │                           ├─ Create txn (pending)       │                          │
    │◄─ 200 { pending } ────────┤                             │                          │
    │                           ├─ Dispatch PayoutJob ───────►│                          │
    │                           │                             ├─ Initiate transfer ─────►│
    │                           │                             │◄─ transfer_ref ──────────┤
    │                           │                             │   (webhook: success)     │
    │                           │                             ├─ DEBIT Withdrawal Escrow │
    │                           │                             ├─ CREDIT Settlement Bank  │
    │                           │                             ├─ txn = completed         │
    │                           │                             │                          │
    │                           │                             │   (if webhook: failed)   │
    │                           │                             ├─ Reverse: DEBIT Escrow   │
    │                           │                             ├─ CREDIT User Wallet      │
    │                           │                             ├─ txn = reversed          │
```

### 7.3 Instant P2P Wallet Transfer

```text
Sender                     AfriPay API (Single Atomic DB::transaction)
  │                              │
  ├─ POST /wallets/transfer ────►│
  │  (Idempotency-Key)           ├─ Validate recipient exists & active
  │                              ├─ Check KYC tier & daily velocity
  │                              ├─ Lock ledger accounts in ascending ID order (deadlock-free)
  │                              ├─ Assert sender available balance >= amount + fee
  │                              ├─ DEBIT  Sender Ledger Account   (amount + fee)
  │                              ├─ CREDIT Recipient Ledger Account (amount)
  │                              ├─ CREDIT Platform Fee Account     (fee, if > 0)
  │                              ├─ Insert completed Transaction records
  │                              ├─ Commit DB Transaction
  │                              ├─ Dispatch TransactionCompleted (afterCommit)
  │◄─ 200 { completed } ─────────┤
```

---

## 8. Security Implementation Notes

1. **Idempotency (`IdempotencyMiddleware`)**
   - Required on all mutating financial endpoints (`POST /wallets/withdraw`, `/wallets/transfer`, `/crypto/buy`, `/crypto/sell`, `/crypto/withdraw`, `/flights/book`, `/airtime/purchase`, `/data/purchase`, `/bills/pay`).
   - Keys are scoped per `(user_id, route, idempotency_key)` in Redis with a 24-hour TTL.
   - Concurrent duplicate requests receive `409 Conflict`; completed duplicate requests replay the original HTTP status and JSON body without re-executing the ledger mutation.

2. **Concurrency & Double-Spend Prevention**
   - All balance reads preceding a debit run inside `DB::transaction()` using `SELECT ... FOR UPDATE`.
   - Accounts involved in multi-party transfers are always locked sorted by primary key (`ORDER BY id ASC`) to prevent circular deadlocks.

3. **Authentication & Session Hygiene**
   - Laravel Sanctum personal access tokens are hashed (SHA-256) at rest.
   - Passwords use Argon2id (`bcrypt`/`argon2id` via `config/hashing.php`).
   - Password changes and account suspensions immediately revoke all active Sanctum tokens.

4. **Data Protection & Auditability**
   - Sensitive KYC fields (BVN, NIN, passport numbers) are encrypted at rest via Laravel's `encrypted` Eloquent cast (`APP_KEY` AES-256-CBC).
   - KYC documents are stored on a **private** S3 disk and served exclusively via short-lived (5-minute) pre-signed URLs to authorized admins.
   - Every financial mutation and admin action writes an immutable entry to `audit_logs` capturing `actor_id`, `action`, `subject_type`, `subject_id`, `ip_address`, `user_agent`, and sanitized before/after diffs.

5. **Webhook Verification**
   - Raw request bodies are verified against provider HMAC signatures (`X-Paystack-Signature` SHA-512, `verif-hash` for Flutterwave) using `hash_equals()`.
   - Every webhook is persisted to `webhook_events` with a unique index on `(provider, event_id)` to guarantee at-most-once processing.

---

## 9. Testing Guide

### Test Environment Configuration
Backend tests use `phpunit.xml` with `DB_DATABASE=afripay_test`, `CACHE_DRIVER=array`, `QUEUE_CONNECTION=sync`, and `PLATFORM_SANDBOX_MODE=true`.

### Writing Backend Tests

- **Unit Tests (`tests/Unit/`)**: Test `LedgerService` invariants, fee calculators, currency conversion with `bcmath`, and adapter payload transformations.
- **Feature Tests (`tests/Feature/`)**: Test full HTTP flows using `RefreshDatabase`, Sanctum `Sanctum::actingAs($user)`, and `Http::fake()` for third-party providers.

Example ledger invariant assertion:
```php
public function test_p2p_transfer_preserves_zero_sum_ledger_balance(): void
{
    $sender = User::factory()->kycLevel(1)->withWallet('NGN', '10000.00')->create();
    $recipient = User::factory()->withWallet('NGN', '0.00')->create();

    Sanctum::actingAs($sender);

    $response = $this->postJson('/api/v1/wallets/transfer', [
        'recipient_identifier' => $recipient->email,
        'currency' => 'NGN',
        'amount' => '2500.00',
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertOk()->assertJsonPath('success', true);

    $this->assertEquals('7500.0000', $sender->wallet('NGN')->fresh()->balance);
    $this->assertEquals('2500.0000', $recipient->wallet('NGN')->fresh()->balance);

    // Zero-sum double-entry assertion
    $totalDebits = LedgerEntry::where('direction', 'debit')->sum('amount');
    $totalCredits = LedgerEntry::where('direction', 'credit')->sum('amount');
    $this->assertEquals($totalDebits, $totalCredits);
}
```

### Mandatory Test Cases for Every New Financial Feature
1. Happy path (balance updated, ledger entries balanced, transaction marked `completed`, event dispatched).
2. Insufficient balance (`422` / `400`, zero ledger entries written).
3. Idempotency replay (second request with same key does not debit twice).
4. KYC level enforcement (Level 0 user rejected on Level 1+ endpoints with `403`).
5. Provider failure / timeout (escrow funds cleanly reversed to user wallet).
6. Unauthorized cross-user access (`WalletPolicy` / `TransactionPolicy` returns `403`).

### Running the Full Suite
```bash
# Backend
cd afripay/backend
php artisan test --parallel
./vendor/bin/pint --test
./vendor/bin/phpstan analyse

# Frontend
cd afripay/frontend
npm run type-check
npm run lint
npm test -- --run
```
