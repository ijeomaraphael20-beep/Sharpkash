<?php

namespace App\Services\Integrations\Payment;

use App\Contracts\PaymentProviderInterface;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\PaymentProviderException;
use App\Services\Integrations\Concerns\LogsIntegrationCalls;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * MockPaymentService
 *
 * Deterministic mock/sandbox payment adapter for local development and automated testing.
 * Supports simulated deposits, bank listings (20 Nigerian banks + multi-country), account
 * verification, transfers, refunds, and forced failure mode.
 *
 * Required Environment Variables:
 *   PLATFORM_SANDBOX_MODE=true            (or PAYMENT_PROVIDER=mock)
 *   MOCK_PAYMENT_FORCE_FAILURE=false      (Set true to simulate gateway failures)
 */
class MockPaymentService implements PaymentProviderInterface
{
    use LogsIntegrationCalls;

    private bool $forceFailure;

    public function __construct(?bool $forceFailure = null)
    {
        $this->forceFailure = $forceFailure
            ?? (bool) config('integrations.payment.mock_force_failure', false);
    }

    /**
     * Initialize a simulated deposit transaction.
     *
     * @param  array{email: string, amount: int, currency?: string, reference?: string, callback_url?: string, metadata?: array} $data
     * @return array{reference: string, payment_link: string, access_code: string, provider: string, sandbox: bool}
     */
    public function initializeDeposit(array $data): array
    {
        $reference = (string) ($data['reference'] ?? ('MOCK_DEP_' . strtoupper(Str::random(12))));
        $this->guardForcedFailure('initializeDeposit', $reference);

        $record = [
            'reference' => $reference,
            'email' => $data['email'] ?? 'sandbox@afripay.africa',
            'amount' => (int) ($data['amount'] ?? 0),
            'currency' => strtoupper((string) ($data['currency'] ?? 'NGN')),
            'status' => 'success',
            'metadata' => $data['metadata'] ?? [],
            'paid_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey('tx', $reference), $record, now()->addHours(24));

        $response = [
            'reference' => $reference,
            'payment_link' => rtrim((string) config('app.url', 'http://localhost:8000'), '/') . '/sandbox/checkout/' . $reference,
            'access_code' => 'mock_acc_' . strtolower(Str::random(12)),
            'provider' => 'mock',
            'sandbox' => true,
        ];

        $this->logApiCall('mock_payment', 'POST', '/mock/deposit/initialize', $data, 200, $response);

        return $response;
    }

    /**
     * Verify a simulated deposit transaction.
     *
     * @return array{status: string, amount: int, currency: string, reference: string, paid_at: string, metadata: array, provider: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $this->guardForcedFailure('verifyTransaction', $reference);

        $cached = Cache::get($this->cacheKey('tx', $reference));

        $status = str_starts_with(strtoupper($reference), 'PENDING_') ? 'pending' : 'success';

        $response = [
            'status' => $cached['status'] ?? $status,
            'amount' => (int) ($cached['amount'] ?? 100000),
            'currency' => (string) ($cached['currency'] ?? 'NGN'),
            'reference' => $reference,
            'paid_at' => $cached['paid_at'] ?? now()->toIso8601String(),
            'metadata' => $cached['metadata'] ?? ['sandbox' => true],
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_payment', 'GET', '/mock/transaction/verify/' . $reference, [], 200, $response);

        return $response;
    }

    /**
     * Simulate initiating a bank transfer payout.
     *
     * @param  array{account_number: string, bank_code: string, amount: int, narration?: string, reference?: string, recipient_name?: string} $data
     * @return array{reference: string, status: string, transfer_code: string, provider: string}
     */
    public function initiateTransfer(array $data): array
    {
        $reference = (string) ($data['reference'] ?? ('MOCK_TRF_' . strtoupper(Str::random(12))));
        $this->guardForcedFailure('initiateTransfer', $reference);

        $transferCode = 'TRF_MOCK_' . strtoupper(Str::random(10));

        $record = [
            'reference' => $reference,
            'transfer_code' => $transferCode,
            'amount' => (int) ($data['amount'] ?? 0),
            'account_number' => $data['account_number'] ?? '',
            'bank_code' => $data['bank_code'] ?? '',
            'narration' => $data['narration'] ?? 'SharpKash Sandbox Transfer',
            'status' => 'success',
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey('trf', $reference), $record, now()->addHours(24));

        $response = [
            'reference' => $reference,
            'status' => 'success',
            'transfer_code' => $transferCode,
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_payment', 'POST', '/mock/transfer', $data, 200, $response);

        return $response;
    }

    /**
     * Simulate verifying a transfer status.
     *
     * @return array{status: string, amount: int, reference: string, reason: ?string, provider: string}
     */
    public function verifyTransfer(string $reference): array
    {
        $this->guardForcedFailure('verifyTransfer', $reference);

        $cached = Cache::get($this->cacheKey('trf', $reference));

        $response = [
            'status' => $cached['status'] ?? 'success',
            'amount' => (int) ($cached['amount'] ?? 50000),
            'reference' => $reference,
            'reason' => $cached['narration'] ?? 'Completed in sandbox mode',
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_payment', 'GET', '/mock/transfer/verify/' . $reference, [], 200, $response);

        return $response;
    }

    /**
     * Return a deterministic list of 20 Nigerian banks (plus select Pan-African banks when requested).
     *
     * @return array<int, array{name: string, code: string, country: string}>
     */
    public function listBanks(string $country = 'NG'): array
    {
        $upperCountry = strtoupper($country);

        $banksByCountry = [
            'NG' => [
                ['name' => 'Access Bank', 'code' => '044', 'country' => 'NG'],
                ['name' => 'Guaranty Trust Bank (GTBank)', 'code' => '058', 'country' => 'NG'],
                ['name' => 'Zenith Bank', 'code' => '057', 'country' => 'NG'],
                ['name' => 'United Bank for Africa (UBA)', 'code' => '033', 'country' => 'NG'],
                ['name' => 'First Bank of Nigeria', 'code' => '011', 'country' => 'NG'],
                ['name' => 'Fidelity Bank', 'code' => '070', 'country' => 'NG'],
                ['name' => 'First City Monument Bank (FCMB)', 'code' => '214', 'country' => 'NG'],
                ['name' => 'Polaris Bank', 'code' => '076', 'country' => 'NG'],
                ['name' => 'Stanbic IBTC Bank', 'code' => '221', 'country' => 'NG'],
                ['name' => 'Sterling Bank', 'code' => '232', 'country' => 'NG'],
                ['name' => 'Union Bank of Nigeria', 'code' => '032', 'country' => 'NG'],
                ['name' => 'Unity Bank', 'code' => '215', 'country' => 'NG'],
                ['name' => 'Wema Bank', 'code' => '035', 'country' => 'NG'],
                ['name' => 'Ecobank Nigeria', 'code' => '050', 'country' => 'NG'],
                ['name' => 'Keystone Bank', 'code' => '082', 'country' => 'NG'],
                ['name' => 'Providus Bank', 'code' => '101', 'country' => 'NG'],
                ['name' => 'Jaiz Bank', 'code' => '301', 'country' => 'NG'],
                ['name' => 'Kuda Microfinance Bank', 'code' => '50211', 'country' => 'NG'],
                ['name' => 'OPay Digital Services', 'code' => '999992', 'country' => 'NG'],
                ['name' => 'PalmPay', 'code' => '999991', 'country' => 'NG'],
            ],
            'GH' => [
                ['name' => 'GCB Bank', 'code' => 'GH040100', 'country' => 'GH'],
                ['name' => 'Ecobank Ghana', 'code' => 'GH130100', 'country' => 'GH'],
                ['name' => 'Absa Bank Ghana', 'code' => 'GH030100', 'country' => 'GH'],
                ['name' => 'Stanbic Bank Ghana', 'code' => 'GH190100', 'country' => 'GH'],
            ],
            'KE' => [
                ['name' => 'KCB Bank Kenya', 'code' => '01', 'country' => 'KE'],
                ['name' => 'Equity Bank Kenya', 'code' => '68', 'country' => 'KE'],
                ['name' => 'NCBA Bank Kenya', 'code' => '07', 'country' => 'KE'],
                ['name' => 'Co-operative Bank of Kenya', 'code' => '11', 'country' => 'KE'],
            ],
            'ZA' => [
                ['name' => 'Standard Bank South Africa', 'code' => '051001', 'country' => 'ZA'],
                ['name' => 'First National Bank (FNB)', 'code' => '250655', 'country' => 'ZA'],
                ['name' => 'Absa Bank South Africa', 'code' => '632005', 'country' => 'ZA'],
                ['name' => 'Nedbank', 'code' => '198765', 'country' => 'ZA'],
            ],
        ];

        $banks = $banksByCountry[$upperCountry] ?? $banksByCountry['NG'];

        $this->logApiCall('mock_payment', 'GET', '/mock/banks', ['country' => $upperCountry], 200, ['count' => count($banks)]);

        return $banks;
    }

    /**
     * Simulate bank account resolution with predictable responses.
     * Account numbers starting with "0000" trigger a verification failure for testing.
     *
     * @return array{account_name: string, account_number: string, bank_code: string, provider: string}
     */
    public function verifyBankAccount(string $accountNumber, string $bankCode): array
    {
        $this->guardForcedFailure('verifyBankAccount', $accountNumber);

        if (str_starts_with($accountNumber, '0000') || ! preg_match('/^\d{10,16}$/', $accountNumber)) {
            throw new PaymentProviderException(
                'Could not resolve bank account name. Please verify account number and bank code.',
                'mock',
                'ACCOUNT_RESOLUTION_FAILED',
                422
            );
        }

        $sampleNames = [
            'ADEBAYO OLUWASEUN JOHNSON',
            'CHINEDUM EMEKA OKAFOR',
            'AMINA IBRAHIM BELLO',
            'TEMITOPE GRACE ADEYEMI',
            'KWAME MENSAH BOATENG',
        ];
        $index = ((int) substr($accountNumber, -2)) % count($sampleNames);

        $response = [
            'account_name' => $sampleNames[$index],
            'account_number' => $accountNumber,
            'bank_code' => $bankCode,
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_payment', 'GET', '/mock/bank/resolve', ['bank_code' => $bankCode], 200, $response);

        return $response;
    }

    /**
     * Simulate refunding a transaction.
     *
     * @return array{status: string, refund_reference: string, amount: float, provider: string}
     */
    public function refund(string $reference, float $amount): array
    {
        $this->guardForcedFailure('refund', $reference);

        $response = [
            'status' => 'processed',
            'refund_reference' => 'MOCK_RF_' . strtoupper(Str::random(10)),
            'amount' => $amount,
            'provider' => 'mock',
        ];

        $this->logApiCall('mock_payment', 'POST', '/mock/refund', ['reference' => $reference, 'amount' => $amount], 200, $response);

        return $response;
    }

    protected function guardForcedFailure(string $operation, string $reference = ''): void
    {
        $upperRef = strtoupper($reference);

        if (str_starts_with($upperRef, 'INSUFFICIENT_')) {
            throw new InsufficientFundsException(
                "Simulated insufficient funds during {$operation}.",
                'mock',
                'MOCK_INSUFFICIENT_FUNDS'
            );
        }

        if ($this->forceFailure || str_starts_with($upperRef, 'FAIL_')) {
            throw new PaymentProviderException(
                "Simulated payment provider failure during {$operation}.",
                'mock',
                'MOCK_FORCED_FAILURE',
                502
            );
        }
    }

    protected function cacheKey(string $prefix, string $reference): string
    {
        return "afripay:mock_payment:{$prefix}:{$reference}";
    }
}
