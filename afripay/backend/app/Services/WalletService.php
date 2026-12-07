<?php

namespace App\Services;

use App\Contracts\PaymentProviderInterface;
use App\Events\DepositReceived;
use App\Events\TransactionCompleted;
use App\Events\WithdrawalProcessed;
use App\Models\BankAccount;
use App\Models\Currency;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * WalletService
 *
 * Manages multi-currency wallets with pessimistic locking (lockForUpdate),
 * atomic DB::transaction boundaries, double-entry ledger bookkeeping, and
 * arbitrary-precision bcmath (DECIMAL 20,8).
 */
class WalletService
{
    private const SCALE = 8;

    public function __construct(
        protected readonly LedgerService $ledgerService,
        protected readonly TransactionService $transactionService,
        protected readonly PaymentProviderInterface $paymentProvider
    ) {}

    /**
     * Provision default NGN primary wallet on user registration.
     */
    public function createDefaultWallet(User $user, string $currencyCode = 'NGN'): Wallet
    {
        return $this->getOrCreateWallet($user, $currencyCode, true);
    }

    public function getOrCreateWallet(User $user, string $currencyCode, bool $isPrimary = false): Wallet
    {
        $code     = strtoupper($currencyCode);
        $currency = Currency::where('code', $code)->first();

        if (!$currency) {
            $currency = Currency::create([
                'code'           => $code,
                'name'           => $code,
                'symbol'         => $code === 'NGN' ? '₦' : ($code === 'USD' ? '$' : $code),
                'decimal_places' => in_array($code, ['BTC', 'ETH', 'USDT'], true) ? 8 : 2,
                'is_crypto'      => in_array($code, ['BTC', 'ETH', 'USDT'], true),
                'is_fiat'        => !in_array($code, ['BTC', 'ETH', 'USDT'], true),
                'is_active'      => true,
            ]);
        }

        $existing = Wallet::where('user_id', $user->id)
            ->where('currency_id', $currency->id)
            ->first();

        if ($existing) {
            return $existing->load('currency', 'ledgerAccount');
        }

        return DB::transaction(function () use ($user, $currency, $code, $isPrimary) {
            $ledgerAccount = $this->ledgerService->getOrCreateUserAccount($user, $code);

            return Wallet::create([
                'uuid'              => (string) Str::uuid(),
                'user_id'           => $user->id,
                'currency_id'       => $currency->id,
                'balance'           => '0.00000000',
                'locked_balance'    => '0.00000000',
                'total_deposited'   => '0.00000000',
                'total_withdrawn'   => '0.00000000',
                'ledger_account_id' => $ledgerAccount->id,
                'is_active'         => true,
                'is_primary'        => $isPrimary,
            ])->load('currency', 'ledgerAccount');
        });
    }

    /**
     * Authoritative wallet balance read directly from double-entry ledger.
     */
    public function getBalance(Wallet $wallet): array
    {
        $wallet->loadMissing('currency', 'ledgerAccount');

        $ledgerBalance = $wallet->ledgerAccount
            ? $this->ledgerService->getBalance($wallet->ledgerAccount)
            : (string) $wallet->balance;

        $locked    = $this->ledgerService->normalizeAmount((string) $wallet->locked_balance);
        $available = bcsub($ledgerBalance, $locked, self::SCALE);

        return [
            'wallet_id'         => $wallet->id,
            'uuid'              => $wallet->uuid,
            'currency'          => $wallet->currency?->code,
            'balance'           => $ledgerBalance,
            'locked_balance'    => $locked,
            'available_balance' => $available,
        ];
    }

    /**
     * Lock funds on a wallet (e.g., pending withdrawal or order).
     */
    public function lock(Wallet $wallet, string $amount): Wallet
    {
        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Lock amount must be positive.');
        }

        return DB::transaction(function () use ($wallet, $amt) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();
            $available    = bcsub((string) $lockedWallet->balance, (string) $lockedWallet->locked_balance, self::SCALE);

            if (bccomp($available, $amt, self::SCALE) < 0) {
                throw new RuntimeException('Insufficient available balance to lock funds.');
            }

            $lockedWallet->locked_balance = bcadd((string) $lockedWallet->locked_balance, $amt, self::SCALE);
            $lockedWallet->save();

            return $lockedWallet;
        });
    }

    /**
     * Release locked funds on a wallet.
     */
    public function unlock(Wallet $wallet, string $amount): Wallet
    {
        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Unlock amount must be positive.');
        }

        return DB::transaction(function () use ($wallet, $amt) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $newLocked = bcsub((string) $lockedWallet->locked_balance, $amt, self::SCALE);
            if (bccomp($newLocked, '0', self::SCALE) < 0) {
                $newLocked = '0.00000000';
            }

            $lockedWallet->locked_balance = $newLocked;
            $lockedWallet->save();

            return $lockedWallet;
        });
    }

    /**
     * Initialize a wallet funding deposit via PaymentProviderInterface.
     */
    public function fund(
        User $user,
        string $currencyCode,
        string $amount,
        string $paymentMethodSlug,
        string $idempotencyKey,
        ?string $callbackUrl = null
    ): array {
        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Deposit amount must be greater than zero.');
        }

        $wallet   = $this->getOrCreateWallet($user, $currencyCode);
        $currency = strtoupper($currencyCode);

        $existingTx = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existingTx) {
            $existingDeposit = Deposit::where('transaction_id', $existingTx->id)->first();
            return [
                'transaction'  => $existingTx,
                'deposit'      => $existingDeposit,
                'reference'    => $existingTx->reference,
                'payment_link' => $existingDeposit?->checkout_url,
            ];
        }

        $reference = 'DEP-' . strtoupper(Str::random(12));

        $tx = $this->transactionService->create([
            'user_id'         => $user->id,
            'type'            => 'deposit',
            'status'          => 'pending',
            'amount'          => $amt,
            'fee'             => '0.00000000',
            'net_amount'      => $amt,
            'currency_code'   => $currency,
            'description'     => "Wallet deposit ({$currency})",
            'reference'       => $reference,
            'idempotency_key' => $idempotencyKey,
            'to_wallet_id'    => $wallet->id,
            'metadata'        => ['payment_method' => $paymentMethodSlug],
        ]);

        // Initialize payment with configured provider (amount in minor unit e.g. kobo)
        $minorAmount = (int) bcmul($amt, '100', 0);
        $providerRes = $this->paymentProvider->initializeDeposit([
            'email'        => $user->email,
            'amount'       => $minorAmount,
            'currency'     => $currency,
            'reference'    => $reference,
            'callback_url' => $callbackUrl ?? (config('app.frontend_url') . '/wallet?ref=' . $reference),
            'metadata'     => ['user_id' => $user->id, 'wallet_id' => $wallet->id],
        ]);

        $paymentMethod = PaymentMethod::where('slug', $paymentMethodSlug)->first()
            ?? PaymentMethod::first();

        $deposit = null;
        if ($paymentMethod) {
            $deposit = Deposit::create([
                'transaction_id'     => $tx->id,
                'user_id'            => $user->id,
                'wallet_id'          => $wallet->id,
                'payment_method_id'  => $paymentMethod->id,
                'amount'             => $amt,
                'fee'                => '0.00000000',
                'net_amount'         => $amt,
                'currency_code'      => $currency,
                'status'             => 'pending',
                'provider_reference' => $providerRes['reference'] ?? $reference,
                'provider_response'  => $providerRes,
                'checkout_url'       => $providerRes['payment_link'] ?? null,
                'expires_at'         => now()->addMinutes(30),
            ]);
        }

        $tx->provider_reference = $providerRes['reference'] ?? $reference;
        $tx->provider_response  = $providerRes;
        $tx->save();

        return [
            'transaction'  => $tx,
            'deposit'      => $deposit,
            'reference'    => $reference,
            'payment_link' => $providerRes['payment_link'] ?? null,
            'access_code'  => $providerRes['access_code'] ?? null,
        ];
    }

    /**
     * Credit a confirmed deposit into a user's wallet using double-entry accounting.
     * Safe to invoke from webhook workers (idempotent check on transaction status).
     */
    public function creditDeposit(Transaction $transaction, ?string $providerReference = null): Transaction
    {
        return DB::transaction(function () use ($transaction, $providerReference) {
            /** @var Transaction $lockedTx */
            $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

            if ($lockedTx->status === 'completed') {
                return $lockedTx;
            }

            /** @var Wallet $wallet */
            $wallet = Wallet::where('id', $lockedTx->to_wallet_id)->lockForUpdate()->firstOrFail();
            $wallet->loadMissing('user', 'currency', 'ledgerAccount');

            $currency      = $lockedTx->currency_code;
            $userLedger    = $wallet->ledgerAccount ?? $this->ledgerService->getOrCreateUserAccount($wallet->user, $currency);
            $clearingAcct  = $this->ledgerService->getOrCreateSystemAccount(
                "AST-CLR-{$currency}",
                "Payment Clearing Asset ({$currency})",
                'asset',
                $currency
            );

            // Double-entry: DEBIT Asset (Clearing) / CREDIT Liability (User Wallet)
            $this->ledgerService->transfer(
                $clearingAcct,
                $userLedger,
                (string) $lockedTx->net_amount,
                $lockedTx,
                "Deposit credit {$lockedTx->reference}",
                $lockedTx->reference
            );

            $wallet->balance         = $this->ledgerService->getBalance($userLedger);
            $wallet->total_deposited = bcadd((string) $wallet->total_deposited, (string) $lockedTx->net_amount, self::SCALE);
            $wallet->save();

            $lockedTx->status             = 'completed';
            $lockedTx->completed_at       = now();
            $lockedTx->provider_reference = $providerReference ?? $lockedTx->provider_reference;
            $lockedTx->save();

            $deposit = Deposit::where('transaction_id', $lockedTx->id)->first();
            if ($deposit) {
                $deposit->status           = 'completed';
                $deposit->webhook_verified = true;
                $deposit->save();
            }

            event(new DepositReceived($lockedTx, $deposit));

            return $lockedTx;
        });
    }

    /**
     * Direct atomic debit from a user's wallet into a target system/clearing account.
     * Used internally by Airtime, Data, Bills, Crypto, Flights, Withdrawals.
     */
    public function debitWallet(
        Wallet $wallet,
        string $amount,
        string $fee,
        Transaction $transaction,
        string $destinationSystemCode,
        string $destinationSystemName,
        string $description
    ): Wallet {
        $amt      = $this->ledgerService->normalizeAmount($amount);
        $feeAmt   = $this->ledgerService->normalizeAmount($fee);
        $totalOut = bcadd($amt, $feeAmt, self::SCALE);

        return DB::transaction(function () use ($wallet, $amt, $feeAmt, $totalOut, $transaction, $destinationSystemCode, $destinationSystemName, $description) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();
            $lockedWallet->loadMissing('user', 'currency', 'ledgerAccount');

            $currency   = $lockedWallet->currency?->code ?? $transaction->currency_code;
            $userLedger = $lockedWallet->ledgerAccount ?? $this->ledgerService->getOrCreateUserAccount($lockedWallet->user, $currency);

            // Authoritative balance check from ledger + locked balance
            $currentBalance = $this->ledgerService->getBalance($userLedger);
            $available      = bcsub($currentBalance, (string) $lockedWallet->locked_balance, self::SCALE);

            if (bccomp($available, $totalOut, self::SCALE) < 0) {
                throw new RuntimeException('Insufficient wallet balance.');
            }

            $destAccount = $this->ledgerService->getOrCreateSystemAccount(
                $destinationSystemCode,
                $destinationSystemName,
                'asset',
                $currency
            );

            // Debit user liability account, credit clearing/settlement account
            $this->ledgerService->transfer(
                $userLedger,
                $destAccount,
                $amt,
                $transaction,
                $description,
                $transaction->reference
            );

            if (bccomp($feeAmt, '0', self::SCALE) > 0) {
                $feeRevenue = $this->ledgerService->getOrCreateSystemAccount(
                    "INC-FEE-{$currency}",
                    "Platform Fee Revenue ({$currency})",
                    'income',
                    $currency
                );
                $this->ledgerService->transfer(
                    $userLedger,
                    $feeRevenue,
                    $feeAmt,
                    $transaction,
                    "Fee for {$transaction->reference}",
                    $transaction->reference
                );
            }

            $lockedWallet->balance = $this->ledgerService->getBalance($userLedger);
            $lockedWallet->save();

            return $lockedWallet;
        });
    }

    /**
     * Direct atomic credit into a user's wallet from a source system account.
     */
    public function creditWallet(
        Wallet $wallet,
        string $amount,
        Transaction $transaction,
        string $sourceSystemCode,
        string $sourceSystemName,
        string $description
    ): Wallet {
        $amt = $this->ledgerService->normalizeAmount($amount);

        return DB::transaction(function () use ($wallet, $amt, $transaction, $sourceSystemCode, $sourceSystemName, $description) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();
            $lockedWallet->loadMissing('user', 'currency', 'ledgerAccount');

            $currency   = $lockedWallet->currency?->code ?? $transaction->currency_code;
            $userLedger = $lockedWallet->ledgerAccount ?? $this->ledgerService->getOrCreateUserAccount($lockedWallet->user, $currency);

            $sourceAccount = $this->ledgerService->getOrCreateSystemAccount(
                $sourceSystemCode,
                $sourceSystemName,
                'asset',
                $currency
            );

            $this->ledgerService->transfer(
                $sourceAccount,
                $userLedger,
                $amt,
                $transaction,
                $description,
                $transaction->reference
            );

            $lockedWallet->balance = $this->ledgerService->getBalance($userLedger);
            $lockedWallet->save();

            return $lockedWallet;
        });
    }

    /**
     * Withdraw funds from user's wallet to a verified bank account.
     */
    public function withdraw(
        User $user,
        string $currencyCode,
        string $amount,
        BankAccount $bankAccount,
        string $idempotencyKey
    ): Transaction {
        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Withdrawal amount must be positive.');
        }

        if ($bankAccount->user_id !== $user->id) {
            throw new RuntimeException('Unauthorized bank account.');
        }

        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $currency  = strtoupper($currencyCode);
        $wallet    = $this->getOrCreateWallet($user, $currency);
        $fee       = $this->ledgerService->normalizeAmount((string) (config('fintech.fees.withdrawal_flat', 50)));
        $reference = 'WDR-' . strtoupper(Str::random(12));

        [$tx, $withdrawal] = DB::transaction(function () use ($user, $wallet, $bankAccount, $amt, $fee, $currency, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'withdrawal',
                'status'          => 'processing',
                'amount'          => $amt,
                'fee'             => $fee,
                'net_amount'      => $amt,
                'currency_code'   => $currency,
                'description'     => "Bank withdrawal to {$bankAccount->bank_name} ({$bankAccount->masked_account_number})",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $wallet->id,
                'metadata'        => [
                    'bank_account_id' => $bankAccount->id,
                    'bank_name'       => $bankAccount->bank_name,
                    'bank_code'       => $bankAccount->bank_code,
                ],
            ]);

            $updatedWallet = $this->debitWallet(
                $wallet,
                $amt,
                $fee,
                $tx,
                "AST-PAY-{$currency}",
                "Payout Clearing Account ({$currency})",
                "Withdrawal payout {$reference}"
            );

            $updatedWallet->total_withdrawn = bcadd((string) $updatedWallet->total_withdrawn, $amt, self::SCALE);
            $updatedWallet->save();

            $withdrawal = Withdrawal::create([
                'transaction_id'  => $tx->id,
                'user_id'         => $user->id,
                'wallet_id'       => $wallet->id,
                'bank_account_id' => $bankAccount->id,
                'amount'          => $amt,
                'fee'             => $fee,
                'net_amount'      => $amt,
                'currency_code'   => $currency,
                'status'          => 'processing',
            ]);

            return [$tx, $withdrawal];
        });

        try {
            $payoutRes = $this->paymentProvider->initiateTransfer([
                'account_number' => (string) $bankAccount->account_number,
                'bank_code'      => $bankAccount->bank_code,
                'amount'         => (int) bcmul($amt, '100', 0),
                'narration'      => "SharpKash Withdrawal {$reference}",
                'reference'      => $reference,
                'recipient_name' => $bankAccount->account_name,
            ]);

            $withdrawal->provider_reference = $payoutRes['reference'] ?? $reference;
            $withdrawal->provider_response  = $payoutRes;
            $withdrawal->status             = ($payoutRes['status'] ?? '') === 'success' ? 'completed' : 'processing';
            $withdrawal->processed_at       = now();
            $withdrawal->save();

            if ($withdrawal->status === 'completed') {
                $tx = $this->transactionService->complete($tx, $withdrawal->provider_reference, $payoutRes);
                event(new WithdrawalProcessed($tx, $withdrawal));
            } else {
                $tx->provider_reference = $withdrawal->provider_reference;
                $tx->provider_response  = $payoutRes;
                $tx->save();
            }

            return $tx;
        } catch (\Throwable $e) {
            Log::error('Withdrawal provider failure, reversing wallet debit', [
                'reference' => $reference,
                'error'     => $e->getMessage(),
            ]);

            // Reverse the debit automatically if provider rejected payout
            $tx->status = 'completed';
            $tx->save();
            $this->transactionService->reverse($tx, 'Provider payout failed: ' . $e->getMessage());
            $this->transactionService->fail($tx, $e->getMessage());

            $withdrawal->status         = 'failed';
            $withdrawal->failure_reason = $e->getMessage();
            $withdrawal->save();

            throw new RuntimeException('Withdrawal failed and funds have been refunded: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Peer-to-peer wallet transfer with deadlock-safe locking and fee deduction.
     */
    public function transfer(
        User $sender,
        User $recipient,
        string $currencyCode,
        string $amount,
        string $idempotencyKey,
        ?string $narration = null
    ): Transaction {
        if ($sender->id === $recipient->id) {
            throw new InvalidArgumentException('Cannot transfer funds to yourself.');
        }

        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Transfer amount must be positive.');
        }

        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $currency        = strtoupper($currencyCode);
        $senderWallet    = $this->getOrCreateWallet($sender, $currency);
        $recipientWallet = $this->getOrCreateWallet($recipient, $currency);

        $feePct   = (string) config('fintech.fees.transfer_percentage', 0.5);
        $feeCap   = (string) config('fintech.fees.transfer_cap', 2000);
        $calcFee  = bcdiv(bcmul($amt, $feePct, self::SCALE), '100', self::SCALE);
        $fee      = bccomp($calcFee, $feeCap, self::SCALE) > 0 ? $this->ledgerService->normalizeAmount($feeCap) : $calcFee;
        $totalOut = bcadd($amt, $fee, self::SCALE);

        return DB::transaction(function () use ($sender, $recipient, $senderWallet, $recipientWallet, $currency, $amt, $fee, $totalOut, $idempotencyKey, $narration) {
            // Lock wallets in ascending ID order to prevent deadlocks
            $ids = [$senderWallet->id, $recipientWallet->id];
            sort($ids);
            Wallet::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            $lockedSender    = Wallet::with('ledgerAccount')->findOrFail($senderWallet->id);
            $lockedRecipient = Wallet::with('ledgerAccount')->findOrFail($recipientWallet->id);

            $senderLedger    = $lockedSender->ledgerAccount ?? $this->ledgerService->getOrCreateUserAccount($sender, $currency);
            $recipientLedger = $lockedRecipient->ledgerAccount ?? $this->ledgerService->getOrCreateUserAccount($recipient, $currency);

            $currentBalance = $this->ledgerService->getBalance($senderLedger);
            $available      = bcsub($currentBalance, (string) $lockedSender->locked_balance, self::SCALE);

            if (bccomp($available, $totalOut, self::SCALE) < 0) {
                throw new RuntimeException('Insufficient wallet balance for transfer and fee.');
            }

            $reference = 'TRF-' . strtoupper(Str::random(12));
            $tx = $this->transactionService->create([
                'user_id'         => $sender->id,
                'type'            => 'transfer',
                'status'          => 'completed',
                'amount'          => $amt,
                'fee'             => $fee,
                'net_amount'      => $amt,
                'currency_code'   => $currency,
                'description'     => $narration ?: "Transfer to {$recipient->full_name}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $lockedSender->id,
                'to_wallet_id'    => $lockedRecipient->id,
                'metadata'        => [
                    'recipient_id'    => $recipient->id,
                    'recipient_email' => $recipient->email,
                    'narration'       => $narration,
                ],
            ]);

            // Transfer principal: DEBIT sender liability / CREDIT recipient liability
            $this->ledgerService->transfer(
                $senderLedger,
                $recipientLedger,
                $amt,
                $tx,
                "P2P transfer {$reference} to {$recipient->email}",
                $reference
            );

            // Transfer fee: DEBIT sender liability / CREDIT platform fee income
            if (bccomp($fee, '0', self::SCALE) > 0) {
                $feeRevenue = $this->ledgerService->getOrCreateSystemAccount(
                    "INC-FEE-{$currency}",
                    "Platform Fee Revenue ({$currency})",
                    'income',
                    $currency
                );
                $this->ledgerService->transfer(
                    $senderLedger,
                    $feeRevenue,
                    $fee,
                    $tx,
                    "Transfer fee {$reference}",
                    $reference
                );
            }

            $lockedSender->balance    = $this->ledgerService->getBalance($senderLedger);
            $lockedRecipient->balance = $this->ledgerService->getBalance($recipientLedger);
            $lockedSender->save();
            $lockedRecipient->save();

            $tx->completed_at = now();
            $tx->save();

            event(new TransactionCompleted($tx));

            return $tx;
        });
    }

    /**
     * Atomic self-wallet currency conversion (e.g. NGN <-> USD / USDT) using double-entry ledger.
     */
    public function convert(
        User $user,
        string $fromCurrency,
        string $toCurrency,
        string $amount,
        string $idempotencyKey
    ): Transaction {
        $from = strtoupper(trim($fromCurrency));
        $to   = strtoupper(trim($toCurrency));

        if ($from === $to) {
            throw new InvalidArgumentException('Choose two different currencies for a self-swap, or enter a recipient email/phone.');
        }

        $amt = $this->ledgerService->normalizeAmount($amount);
        if (bccomp($amt, '0', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Conversion amount must be positive.');
        }

        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        // USD-anchored FX reference rates (1 USD = X currency)
        $perUsd = [
            'USD'  => '1.00000000',
            'USDT' => '1.00000000',
            'NGN'  => '1580.00000000',
            'GBP'  => '0.79000000',
            'EUR'  => '0.92000000',
            'GHS'  => '15.50000000',
            'KES'  => '129.00000000',
            'ZAR'  => '18.20000000',
        ];

        if (!isset($perUsd[$from]) || !isset($perUsd[$to])) {
            throw new InvalidArgumentException("Currency conversion from {$from} to {$to} is not currently supported.");
        }

        $usdValue       = bcdiv($amt, $perUsd[$from], self::SCALE);
        $convertedRaw   = bcmul($usdValue, $perUsd[$to], self::SCALE);
        $feePct         = (string) config('fintech.fees.fx_spread_percentage', 0.5);
        $fee            = bcdiv(bcmul($amt, $feePct, self::SCALE), '100', self::SCALE);
        $convertedAmt   = $this->ledgerService->normalizeAmount($convertedRaw);
        $sourceWallet   = $this->getOrCreateWallet($user, $from);
        $targetWallet   = $this->getOrCreateWallet($user, $to);
        $reference      = 'FXC-' . strtoupper(Str::random(12));

        return DB::transaction(function () use ($user, $sourceWallet, $targetWallet, $from, $to, $amt, $fee, $convertedAmt, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'transfer',
                'status'          => 'completed',
                'amount'          => $amt,
                'fee'             => $fee,
                'net_amount'      => $convertedAmt,
                'currency_code'   => $from,
                'description'     => "Converted {$from} to {$to} ({$convertedAmt} {$to})",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $sourceWallet->id,
                'to_wallet_id'    => $targetWallet->id,
                'metadata'        => [
                    'conversion'       => true,
                    'from_currency'    => $from,
                    'to_currency'      => $to,
                    'converted_amount' => $convertedAmt,
                ],
            ]);

            $this->debitWallet(
                $sourceWallet,
                $amt,
                $fee,
                $tx,
                "AST-FX-{$from}",
                "FX Liquidity Settlement ({$from})",
                "FX conversion debit {$reference}"
            );

            $this->creditWallet(
                $targetWallet,
                $convertedAmt,
                $tx,
                "AST-FX-{$to}",
                "FX Liquidity Settlement ({$to})",
                "FX conversion credit {$reference}"
            );

            $tx->completed_at = now();
            $tx->save();

            event(new TransactionCompleted($tx));

            return $tx;
        });
    }
}
