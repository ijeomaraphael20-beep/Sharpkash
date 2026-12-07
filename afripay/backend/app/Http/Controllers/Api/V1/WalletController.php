<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletResource;
use App\Models\BankAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WalletController extends Controller
{
    public function __construct(
        protected readonly WalletService $walletService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->wallets()->count() === 0) {
            $this->walletService->createDefaultWallet($user, 'NGN');
        }

        $wallets = $user->wallets()->with('currency')->get();
        return $this->success(WalletResource::collection($wallets));
    }

    public function show(Request $request, string $currencyOrId): JsonResponse
    {
        $user = $request->user();

        if (is_numeric($currencyOrId)) {
            $wallet = Wallet::with('currency')->where('user_id', $user->id)->findOrFail((int) $currencyOrId);
        } else {
            $wallet = $this->walletService->getOrCreateWallet($user, strtoupper($currencyOrId));
        }

        $this->authorize('view', $wallet);

        return $this->success(new WalletResource($wallet));
    }

    public function balance(Request $request, string $walletId): JsonResponse
    {
        $user = $request->user();
        $wallet = is_numeric($walletId)
            ? Wallet::with('currency', 'ledgerAccount')->where('user_id', $user->id)->findOrFail((int) $walletId)
            : $this->walletService->getOrCreateWallet($user, strtoupper($walletId));

        $this->authorize('view', $wallet);

        return $this->success($this->walletService->getBalance($wallet));
    }

    public function fund(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'currency'       => ['sometimes', 'string', 'max:10'],
            'amount'         => ['required', 'numeric', 'min:100', 'max:50000000'],
            'payment_method' => ['sometimes', 'string', 'max:50'],
            'provider'       => ['sometimes', 'string', 'max:50'],
            'callback_url'   => ['sometimes', 'nullable', 'url'],
        ]);

        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $result = $this->walletService->fund(
                $request->user(),
                $validated['currency'] ?? 'NGN',
                (string) $validated['amount'],
                $validated['payment_method'] ?? 'paystack_card',
                $idempotencyKey,
                $validated['callback_url'] ?? null
            );

            // In sandbox mode with mock payment provider, verify and settle deposit into the double-entry ledger immediately
            $isMockProvider = ($validated['provider'] ?? null) === 'mock'
                || (config('fintech.sandbox_mode', env('PLATFORM_SANDBOX_MODE', false))
                    && env('PAYMENT_PROVIDER', 'mock') === 'mock');

            if ($isMockProvider) {
                $settledTx = $this->walletService->creditDeposit($result['transaction'], $result['reference']);
                $result['transaction']  = $settledTx;
                $result['payment_link'] = null;
            }

            return $this->created([
                'reference'    => $result['reference'],
                'payment_link' => $result['payment_link'],
                'access_code'  => $result['access_code'] ?? null,
                'transaction'  => new TransactionResource($result['transaction']),
            ], $isMockProvider ? 'Sandbox deposit settled to your wallet.' : 'Deposit initialized successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'currency'        => ['sometimes', 'string', 'max:10'],
            'amount'          => ['required', 'numeric', 'min:100', 'max:20000000'],
            'bank_account_id' => ['required_without_all:bank_code,account_number', 'nullable', 'integer', 'exists:bank_accounts,id'],
            'bank_code'       => ['required_without:bank_account_id', 'nullable', 'string', 'max:20'],
            'account_number'  => ['required_without:bank_account_id', 'nullable', 'string', 'min:10', 'max:20'],
            'bank_name'       => ['sometimes', 'nullable', 'string', 'max:150'],
            'account_name'    => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        if (!empty($validated['bank_account_id'])) {
            $bankAccount = BankAccount::where('user_id', $user->id)->findOrFail($validated['bank_account_id']);
        } else {
            $bankAccount = BankAccount::create([
                'user_id'        => $user->id,
                'bank_code'      => $validated['bank_code'],
                'bank_name'      => $validated['bank_name'] ?? 'Nigerian Bank (' . $validated['bank_code'] . ')',
                'account_number' => $validated['account_number'],
                'account_name'   => $validated['account_name'] ?? $user->full_name,
                'country_code'   => 'NG',
                'is_verified'    => true,
                'is_primary'     => false,
            ]);
        }

        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $tx = $this->walletService->withdraw(
                $user,
                $validated['currency'] ?? 'NGN',
                (string) $validated['amount'],
                $bankAccount,
                $idempotencyKey
            );

            return $this->success(new TransactionResource($tx), 'Withdrawal initiated successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function transfer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'currency'        => ['sometimes', 'string', 'max:10'],
            'from_currency'   => ['sometimes', 'string', 'max:10'],
            'to_currency'     => ['sometimes', 'nullable', 'string', 'max:10'],
            'amount'          => ['required', 'numeric', 'min:1', 'max:10000000'],
            'recipient'       => ['nullable', 'string'],
            'recipient_email' => ['nullable', 'email'],
            'recipient_id'    => ['nullable', 'integer'],
            'narration'       => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $fromCurrency   = strtoupper((string) ($validated['currency'] ?? $validated['from_currency'] ?? 'NGN'));
        $toCurrency     = !empty($validated['to_currency']) ? strtoupper((string) $validated['to_currency']) : null;
        $hasRecipient   = !empty($validated['recipient_id'])
            || trim((string) ($validated['recipient'] ?? '')) !== ''
            || trim((string) ($validated['recipient_email'] ?? '')) !== '';
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        // Self-swap currency conversion when recipient is omitted and currencies differ
        if (!$hasRecipient && $toCurrency && $toCurrency !== $fromCurrency) {
            try {
                $tx = $this->walletService->convert(
                    $request->user(),
                    $fromCurrency,
                    $toCurrency,
                    (string) $validated['amount'],
                    $idempotencyKey
                );

                return $this->success(new TransactionResource($tx), "Converted {$fromCurrency} to {$toCurrency} successfully.");
            } catch (\Throwable $e) {
                return $this->error($e->getMessage(), 422);
            }
        }

        if (!$hasRecipient) {
            return $this->error(
                'Enter a recipient email/phone, or pick two different currencies (e.g. NGN to USD) to convert between your wallets.',
                422,
                null,
                'RECIPIENT_REQUIRED'
            );
        }

        $recipient = null;
        if (!empty($validated['recipient_id'])) {
            $recipient = User::find((int) $validated['recipient_id']);
        }
        if (!$recipient) {
            $recipientIdentifier = ltrim(trim((string) ($validated['recipient'] ?? $validated['recipient_email'] ?? '')), '@');
            if ($recipientIdentifier !== '') {
                $recipient = User::where('email', strtolower($recipientIdentifier))
                    ->orWhere('phone', $recipientIdentifier)
                    ->orWhere('uuid', $recipientIdentifier)
                    ->orWhere('referral_code', strtoupper($recipientIdentifier))
                    ->first();
            }
        }

        if (!$recipient) {
            return $this->error('Recipient account not found.', 404, null, 'RECIPIENT_NOT_FOUND');
        }

        try {
            $tx = $this->walletService->transfer(
                $request->user(),
                $recipient,
                $fromCurrency,
                (string) $validated['amount'],
                $idempotencyKey,
                $validated['narration'] ?? null
            );

            return $this->success(new TransactionResource($tx), 'Transfer completed successfully.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function transactions(Request $request): JsonResponse
    {
        $query = Transaction::where('user_id', $request->user()->id)->latest();

        if ($request->filled('currency')) {
            $query->where('currency_code', strtoupper($request->input('currency')));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator, TransactionResource::collection($paginator->items()));
    }

    public function statement(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'currency'  => ['sometimes', 'nullable', 'string', 'max:10'],
            'date_from' => ['required', 'date'],
            'date_to'   => ['required', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Transaction::where('user_id', $request->user()->id)
            ->whereBetween('created_at', [$validated['date_from'] . ' 00:00:00', $validated['date_to'] . ' 23:59:59'])
            ->orderBy('created_at');

        if (!empty($validated['currency'])) {
            $query->where('currency_code', strtoupper($validated['currency']));
        }

        $transactions = $query->get();

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Reference', 'Type', 'Currency', 'Amount', 'Fee', 'Net Amount', 'Status', 'Description']);
            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $tx->created_at?->toIso8601String(),
                    $tx->reference,
                    $tx->type,
                    $tx->currency_code,
                    (string) $tx->amount,
                    (string) $tx->fee,
                    (string) $tx->net_amount,
                    $tx->status,
                    $tx->description,
                ]);
            }
            fclose($handle);
        }, 'afripay-statement-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
