<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentProviderInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\BankAccountResource;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function __construct(
        protected readonly PaymentProviderInterface $paymentProvider
    ) {}

    public function listBanks(Request $request): JsonResponse
    {
        $country = strtoupper((string) $request->input('country', 'NG'));
        $banks   = $this->paymentProvider->listBanks($country);

        return $this->success($banks);
    }

    public function verifyAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_number' => ['required', 'string', 'digits:10'],
            'bank_code'      => ['required', 'string', 'max:20'],
        ]);

        try {
            $resolved = $this->paymentProvider->verifyBankAccount(
                $validated['account_number'],
                $validated['bank_code']
            );
            return $this->success($resolved, 'Bank account verified.');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()->bankAccounts()->latest()->get();
        return $this->success(BankAccountResource::collection($accounts));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_code'      => ['sometimes', 'string', 'max:20'],
            'bank_name'      => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'digits:10'],
            'account_name'   => ['required', 'string', 'max:255'],
            'country_code'   => ['sometimes', 'string', 'size:2'],
            'is_primary'     => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        if (!empty($validated['is_primary'])) {
            $user->bankAccounts()->update(['is_primary' => false]);
        }

        $account = BankAccount::create([
            'user_id'        => $user->id,
            'bank_code'      => $validated['bank_code'] ?? '000',
            'bank_name'      => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_name'   => $validated['account_name'],
            'country_code'   => strtoupper($validated['country_code'] ?? 'NG'),
            'is_verified'    => true,
            'is_primary'     => $validated['is_primary'] ?? ($user->bankAccounts()->count() === 0),
        ]);

        return $this->created(new BankAccountResource($account), 'Bank account linked successfully.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $account = BankAccount::where('user_id', $request->user()->id)->findOrFail($id);
        $account->delete();

        return $this->success(null, 'Bank account removed.');
    }
}
