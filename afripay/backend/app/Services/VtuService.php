<?php

namespace App\Services;

use App\Contracts\VtuProviderInterface;
use App\Models\AirtimePurchase;
use App\Models\DataPackage;
use App\Models\DataPurchase;
use App\Models\TelecomProvider;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class VtuService
{
    private const SCALE = 8;

    public function __construct(
        protected readonly VtuProviderInterface $vtuProvider,
        protected readonly WalletService $walletService,
        protected readonly TransactionService $transactionService,
        protected readonly LedgerService $ledgerService
    ) {}

    public function getProviders(): array
    {
        $dbProviders = TelecomProvider::where('is_active', true)->get();
        if ($dbProviders->isNotEmpty()) {
            return $dbProviders->map(fn ($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'slug'         => $p->slug,
                'network_code' => $p->network_code,
                'logo'         => $p->logo_url,
            ])->all();
        }

        return $this->vtuProvider->getProviders();
    }

    public function getDataPackages(?string $networkOrProviderId = null): array
    {
        $query = DataPackage::with('provider')->where('is_active', true);

        if ($networkOrProviderId !== null) {
            $query->whereHas('provider', function ($q) use ($networkOrProviderId) {
                if (is_numeric($networkOrProviderId)) {
                    $q->where('id', (int) $networkOrProviderId);
                } else {
                    $key = strtolower(trim($networkOrProviderId));
                    $aliases = [$key, "{$key}-ng"];
                    if ($key === '9mobile') {
                        $aliases[] = 'etisalat';
                    }
                    $q->whereIn('slug', $aliases)
                      ->orWhereIn('network_code', $aliases);
                }
            });
        }

        $packages = $query->orderBy('price')->get();
        if ($packages->isNotEmpty()) {
            return $packages->map(fn ($pkg) => [
                'id'             => $pkg->id,
                'code'           => $pkg->code,
                'name'           => $pkg->name,
                'size'           => $pkg->data_allowance,
                'validity'       => $pkg->validity_days . ' days',
                'validity_days'  => $pkg->validity_days,
                'price'          => (float) $pkg->price,
                'network'        => strtoupper((string) ($pkg->provider?->slug ?? $pkg->provider?->name ?? '')),
                'provider'       => $pkg->provider?->slug,
                'provider_name'  => $pkg->provider?->name,
            ])->all();
        }

        return $this->vtuProvider->getDataPackages(strtolower($networkOrProviderId ?? 'mtn'));
    }

    /**
     * Purchase airtime atomically with automatic refund on VTU provider failure.
     */
    public function purchaseAirtime(
        User $user,
        string $networkIdentifier,
        string $phone,
        string $amountInput,
        string $idempotencyKey
    ): AirtimePurchase {
        $existingTx = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existingTx) {
            $existing = AirtimePurchase::where('transaction_id', $existingTx->id)->with('provider', 'transaction')->first();
            if ($existing) {
                return $existing;
            }
        }

        $amount = $this->ledgerService->normalizeAmount($amountInput);
        if (bccomp($amount, '50', self::SCALE) < 0) {
            throw new InvalidArgumentException('Minimum airtime purchase amount is 50 NGN.');
        }

        $provider = $this->resolveTelecomProvider($networkIdentifier);
        $wallet   = $this->walletService->getOrCreateWallet($user, 'NGN');
        $reference = 'AIR-' . strtoupper(Str::random(12));

        [$tx, $purchase] = DB::transaction(function () use ($user, $provider, $wallet, $phone, $amount, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'airtime',
                'status'          => 'processing',
                'amount'          => $amount,
                'fee'             => '0.00000000',
                'net_amount'      => $amount,
                'currency_code'   => 'NGN',
                'description'     => "{$provider->name} airtime top-up",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $wallet->id,
                'metadata'        => ['provider' => $provider->slug],
            ]);

            $this->walletService->debitWallet(
                $wallet,
                $amount,
                '0',
                $tx,
                'AST-VTU-NGN',
                'VTU Settlement Account (NGN)',
                "Airtime purchase {$reference}"
            );

            $purchase = AirtimePurchase::create([
                'uuid'           => (string) Str::uuid(),
                'user_id'        => $user->id,
                'wallet_id'      => $wallet->id,
                'transaction_id' => $tx->id,
                'provider_id'    => $provider->id,
                'phone_number'   => $phone,
                'amount'         => $amount,
                'status'         => 'processing',
            ]);

            return [$tx, $purchase];
        });

        try {
            $res = $this->vtuProvider->purchaseAirtime([
                'phone'         => $phone,
                'provider_code' => $provider->network_code ?? $provider->slug,
                'amount'        => (float) $amount,
                'reference'     => $reference,
            ]);

            $isSuccess = in_array(strtolower($res['status'] ?? ''), ['success', 'successful', 'completed'], true);

            if (!$isSuccess) {
                throw new RuntimeException($res['message'] ?? 'Provider rejected airtime purchase.');
            }

            $purchase->status             = 'successful';
            $purchase->provider_reference = $res['provider_reference'] ?? $reference;
            $purchase->provider_response  = $res;
            $purchase->save();

            $this->transactionService->complete($tx, $purchase->provider_reference, $res);

            return $purchase->fresh(['provider', 'transaction']);
        } catch (\Throwable $e) {
            // Auto-refund user wallet via balanced reversal
            $tx->status = 'completed';
            $tx->save();
            $this->transactionService->reverse($tx, 'Airtime provider failed: ' . $e->getMessage());
            $this->transactionService->fail($tx, $e->getMessage());

            $purchase->status            = 'failed';
            $purchase->provider_response = ['error' => $e->getMessage()];
            $purchase->save();

            throw new RuntimeException('Airtime purchase failed and wallet was refunded: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Purchase data bundle atomically with automatic refund on failure.
     */
    public function purchaseData(
        User $user,
        string $networkIdentifier,
        string $phone,
        string|int $packageIdentifier,
        string $idempotencyKey
    ): DataPurchase {
        $existingTx = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existingTx) {
            $existing = DataPurchase::where('transaction_id', $existingTx->id)->with('provider', 'package', 'transaction')->first();
            if ($existing) {
                return $existing;
            }
        }

        $provider = $this->resolveTelecomProvider($networkIdentifier);
        $package  = DataPackage::where('provider_id', $provider->id)
            ->where(function ($q) use ($packageIdentifier) {
                if (is_numeric($packageIdentifier)) {
                    $q->where('id', (int) $packageIdentifier);
                }
                $q->orWhere('code', (string) $packageIdentifier);
            })
            ->where('is_active', true)
            ->firstOrFail();

        $amount    = $this->ledgerService->normalizeAmount((string) $package->price);
        $wallet    = $this->walletService->getOrCreateWallet($user, 'NGN');
        $reference = 'DAT-' . strtoupper(Str::random(12));

        [$tx, $purchase] = DB::transaction(function () use ($user, $provider, $package, $wallet, $phone, $amount, $reference, $idempotencyKey) {
            $tx = $this->transactionService->create([
                'user_id'         => $user->id,
                'type'            => 'data',
                'status'          => 'processing',
                'amount'          => $amount,
                'fee'             => '0.00000000',
                'net_amount'      => $amount,
                'currency_code'   => 'NGN',
                'description'     => "{$provider->name} {$package->name}",
                'reference'       => $reference,
                'idempotency_key' => $idempotencyKey,
                'from_wallet_id'  => $wallet->id,
                'metadata'        => ['provider' => $provider->slug, 'package_code' => $package->code],
            ]);

            $this->walletService->debitWallet(
                $wallet,
                $amount,
                '0',
                $tx,
                'AST-VTU-NGN',
                'VTU Settlement Account (NGN)',
                "Data purchase {$reference}"
            );

            $purchase = DataPurchase::create([
                'uuid'           => (string) Str::uuid(),
                'user_id'        => $user->id,
                'wallet_id'      => $wallet->id,
                'transaction_id' => $tx->id,
                'provider_id'    => $provider->id,
                'package_id'     => $package->id,
                'phone_number'   => $phone,
                'amount'         => $amount,
                'status'         => 'processing',
            ]);

            return [$tx, $purchase];
        });

        try {
            $res = $this->vtuProvider->purchaseData([
                'phone'         => $phone,
                'provider_code' => $provider->network_code ?? $provider->slug,
                'package_id'    => $package->code,
                'reference'     => $reference,
            ]);

            $isSuccess = in_array(strtolower($res['status'] ?? ''), ['success', 'successful', 'completed'], true);
            if (!$isSuccess) {
                throw new RuntimeException($res['message'] ?? 'Provider rejected data purchase.');
            }

            $purchase->status             = 'successful';
            $purchase->provider_reference = $res['provider_reference'] ?? $reference;
            $purchase->provider_response  = $res;
            $purchase->save();

            $this->transactionService->complete($tx, $purchase->provider_reference, $res);

            return $purchase->fresh(['provider', 'package', 'transaction']);
        } catch (\Throwable $e) {
            $tx->status = 'completed';
            $tx->save();
            $this->transactionService->reverse($tx, 'Data provider failed: ' . $e->getMessage());
            $this->transactionService->fail($tx, $e->getMessage());

            $purchase->status            = 'failed';
            $purchase->provider_response = ['error' => $e->getMessage()];
            $purchase->save();

            throw new RuntimeException('Data purchase failed and wallet was refunded: ' . $e->getMessage(), 0, $e);
        }
    }

    private function resolveTelecomProvider(string $identifier): TelecomProvider
    {
        $query = TelecomProvider::where('is_active', true);

        if (is_numeric($identifier)) {
            $provider = (clone $query)->where('id', (int) $identifier)->first();
            if ($provider) {
                return $provider;
            }
        }

        $slug = strtolower(trim($identifier));
        $aliases = [$slug, "{$slug}-ng"];
        if ($slug === '9mobile') {
            $aliases[] = 'etisalat';
        }
        $provider = $query->where(function ($q) use ($slug, $aliases) {
            $q->whereIn('slug', $aliases)
              ->orWhereIn('network_code', $aliases)
              ->orWhereRaw('LOWER(name) = ?', [$slug]);
        })->first();

        if (!$provider && (config('fintech.sandbox_mode', env('PLATFORM_SANDBOX_MODE', false)) || app()->runningUnitTests())) {
            $known = ['mtn', 'airtel', 'glo', '9mobile'];
            if (in_array($slug, $known, true)) {
                $countryId = \App\Models\Country::firstOrCreate(
                    ['code' => 'NG'],
                    ['name' => 'Nigeria', 'phone_code' => '+234', 'currency_code' => 'NGN', 'is_active' => true]
                )->id;

                return TelecomProvider::create([
                    'name'         => strtoupper($slug),
                    'slug'         => $slug,
                    'country_id'   => $countryId,
                    'network_code' => $slug,
                    'is_active'    => true,
                ]);
            }
        }

        if (!$provider) {
            throw new InvalidArgumentException("Telecom provider '{$identifier}' not found or inactive.");
        }

        return $provider;
    }
}
