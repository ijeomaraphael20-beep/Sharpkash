<?php

namespace App\Contracts;

/**
 * PaymentProviderInterface
 *
 * Contract for all payment gateway adapters.
 * Implementations: PaystackService, FlutterwaveService, MockPaymentService
 *
 * Required ENV vars per implementation:
 *   PAYMENT_PROVIDER=paystack|flutterwave|mock
 *   PAYSTACK_SECRET_KEY, PAYSTACK_PUBLIC_KEY
 *   FLUTTERWAVE_SECRET_KEY, FLUTTERWAVE_PUBLIC_KEY, FLUTTERWAVE_ENCRYPTION_KEY
 */
interface PaymentProviderInterface
{
    /**
     * Initialize a deposit/payment.
     *
     * @param  array{email: string, amount: int, currency: string, reference: string, callback_url: string, metadata?: array} $data
     * @return array{reference: string, payment_link: string, access_code?: string}
     */
    public function initializeDeposit(array $data): array;

    /**
     * Verify a transaction by its reference.
     *
     * @return array{status: string, amount: int, currency: string, reference: string, paid_at?: string, metadata?: array}
     */
    public function verifyTransaction(string $reference): array;

    /**
     * Initiate a bank transfer (payout).
     *
     * @param  array{account_number: string, bank_code: string, amount: int, narration: string, reference: string, recipient_name?: string} $data
     * @return array{reference: string, status: string, transfer_code?: string}
     */
    public function initiateTransfer(array $data): array;

    /**
     * Verify a transfer by its reference.
     *
     * @return array{status: string, amount: int, reference: string, reason?: string}
     */
    public function verifyTransfer(string $reference): array;

    /**
     * List supported banks for a given country.
     *
     * @return array<int, array{name: string, code: string, country: string}>
     */
    public function listBanks(string $country = 'NG'): array;

    /**
     * Verify a bank account number.
     *
     * @return array{account_name: string, account_number: string, bank_code: string}
     */
    public function verifyBankAccount(string $accountNumber, string $bankCode): array;

    /**
     * Refund a transaction.
     *
     * @return array{status: string, refund_reference: string}
     */
    public function refund(string $reference, float $amount): array;
}
