<?php

namespace App\Contracts;

/**
 * SmsProviderInterface
 *
 * Contract for SMS provider adapters.
 * Implementations: TermiiService, MockSmsService
 *
 * Required ENV vars:
 *   SMS_PROVIDER=termii|mock
 *   TERMII_API_KEY
 *   TERMII_SENDER_ID=AfriPay
 *   TERMII_BASE_URL=https://api.ng.termii.com/api
 */
interface SmsProviderInterface
{
    /**
     * Send an OTP code to a phone number.
     *
     * @param  string $phone International format e.g. +2348012345678
     * @param  string $otp   The OTP code to deliver
     */
    public function sendOtp(string $phone, string $otp): bool;

    /**
     * Send a notification/informational SMS.
     *
     * @param  string $phone   International format e.g. +2348012345678
     * @param  string $message The message body (max 160 chars for single SMS)
     */
    public function sendNotification(string $phone, string $message): bool;
}
