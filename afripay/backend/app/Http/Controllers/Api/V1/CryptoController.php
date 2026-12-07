<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CryptoOrderResource;
use App\Http\Resources\WalletResource;
use App\Models\CryptoAsset;
use App\Models\CryptoOrder;
use App\Services\CryptoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CryptoController extends Controller
{
    public function __construct(
        protected readonly CryptoService $cryptoService
    ) {}

    public function assets(): JsonResponse
    {
        $assets = CryptoAsset::with('latestRate')->where('is_active', true)->get();
        $rates  = [];
        try {
            $rates = $this->cryptoService->getAllRates();
        } catch (\Throwable) {
            // Fall back to latest DB rate if external quote provider is unavailable
        }

        $enriched = $assets->map(function (CryptoAsset $asset) use ($rates) {
            $sym     = strtoupper($asset->symbol);
            $quote   = $rates[$sym] ?? null;
            $usd     = (float) ($quote['usd'] ?? ($sym === 'USDT' ? 1.0 : ($asset->latestRate ? ((float) $asset->latestRate->market_rate / 1600) : 0)));
            $ngn     = (float) ($quote['ngn'] ?? ($asset->latestRate?->market_rate ?? ($usd * 1600)));
            $chgPct  = (float) ($quote['change_24h'] ?? 0);
            $chgUsd  = round($usd * ($chgPct / 100), 4);

            return array_merge($asset->toArray(), [
                'current_price'               => $usd,
                'ngn_price'                   => $ngn,
                'buy_rate'                    => (float) ($quote['ngn_buy'] ?? $asset->latestRate?->buy_rate ?? $ngn),
                'sell_rate'                   => (float) ($quote['ngn_sell'] ?? $asset->latestRate?->sell_rate ?? $ngn),
                'price_change_24h'            => $chgUsd,
                'price_change_percentage_24h' => $chgPct,
            ]);
        });

        return $this->success($enriched);
    }

    public function rates(): JsonResponse
    {
        return $this->success($this->cryptoService->getAllRates());
    }

    public function rate(string $symbol): JsonResponse
    {
        try {
            return $this->success($this->cryptoService->getRate($symbol));
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 404);
        }
    }

    public function buy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset'      => ['required_without:symbol', 'nullable', 'string', 'max:20'],
            'symbol'     => ['required_without:asset', 'nullable', 'string', 'max:20'],
            'amount'     => ['required_without:amount_ngn', 'nullable', 'numeric', 'gt:0'],
            'amount_ngn' => ['required_without:amount', 'nullable', 'numeric', 'gt:0'],
            'rate_id'    => ['sometimes', 'nullable', 'integer'],
            'currency'   => ['sometimes', 'string', 'max:10'],
        ]);

        if (!empty($validated['rate_id'])) {
            $rate = \App\Models\CryptoRate::find((int) $validated['rate_id']);
            if (!$rate || ($rate->expires_at && $rate->expires_at->isPast())) {
                return $this->error('The quoted crypto exchange rate has expired. Please request a fresh quote.', 422, null, 'RATE_EXPIRED');
            }
        }

        $symbol         = strtoupper((string) ($validated['asset'] ?? $validated['symbol']));
        $fiatAmount     = (string) ($validated['amount_ngn'] ?? $validated['amount']);
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $order = $this->cryptoService->buy(
                $request->user(),
                $symbol,
                $fiatAmount,
                $idempotencyKey,
                $validated['currency'] ?? 'NGN'
            );

            return $this->created(new CryptoOrderResource($order), "Successfully purchased {$symbol}.");
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function sell(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset'    => ['required_without:symbol', 'nullable', 'string', 'max:20'],
            'symbol'   => ['required_without:asset', 'nullable', 'string', 'max:20'],
            'amount'   => ['required', 'numeric', 'gt:0'],
            'currency' => ['sometimes', 'string', 'max:10'],
        ]);

        $symbol         = strtoupper((string) ($validated['asset'] ?? $validated['symbol']));
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $order = $this->cryptoService->sell(
                $request->user(),
                $symbol,
                (string) $validated['amount'],
                $idempotencyKey,
                $validated['currency'] ?? 'NGN'
            );

            return $this->created(new CryptoOrderResource($order), "Successfully sold {$symbol}.");
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function depositAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset'   => ['sometimes', 'string', 'max:20'],
            'symbol'  => ['sometimes', 'string', 'max:20'],
            'network' => ['sometimes', 'string', 'max:30'],
        ]);

        $symbol  = strtoupper((string) ($validated['asset'] ?? $validated['symbol'] ?? 'USDT'));
        $network = strtoupper((string) ($validated['network'] ?? 'TRC20'));

        try {
            $address = $this->cryptoService->getDepositAddress($request->user(), $symbol, $network);
            return $this->success($address);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'asset'   => ['required_without:symbol', 'nullable', 'string', 'max:20'],
            'symbol'  => ['required_without:asset', 'nullable', 'string', 'max:20'],
            'amount'  => ['required', 'numeric', 'gt:0'],
            'network' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'min:20', 'max:128', new \App\Rules\ValidCryptoAddress((string) $request->input('network', 'TRC20'))],
        ]);

        $symbol         = strtoupper((string) ($validated['asset'] ?? $validated['symbol']));
        $idempotencyKey = $request->header('X-Idempotency-Key', (string) Str::uuid());

        try {
            $withdrawal = $this->cryptoService->withdraw(
                $request->user(),
                $symbol,
                (string) $validated['amount'],
                $validated['address'],
                $validated['network'],
                $idempotencyKey
            );

            return $this->created($withdrawal, 'Crypto withdrawal initiated.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function orders(Request $request): JsonResponse
    {
        $query = CryptoOrder::with('asset', 'transaction')
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated($paginator, CryptoOrderResource::collection($paginator->items()));
    }

    public function order(Request $request, string $reference): JsonResponse
    {
        $order = CryptoOrder::with('asset', 'transaction')
            ->where('user_id', $request->user()->id)
            ->where(function ($q) use ($reference) {
                $q->where('uuid', $reference)
                  ->orWhereHas('transaction', fn ($tq) => $tq->where('reference', $reference));
            })
            ->firstOrFail();

        return $this->success(new CryptoOrderResource($order));
    }

    public function portfolio(Request $request): JsonResponse
    {
        $wallets = $request->user()->wallets()
            ->with('currency')
            ->whereHas('currency', fn ($q) => $q->where('is_crypto', true))
            ->get();

        $rates = $this->cryptoService->getAllRates();

        return $this->success([
            'wallets' => WalletResource::collection($wallets),
            'rates'   => $rates,
        ]);
    }
}
