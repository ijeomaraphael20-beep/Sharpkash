<?php

namespace App\Jobs;

use App\Contracts\SmsProviderInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SendSmsNotification
 *
 * Asynchronous queue worker that dispatches transactional SMS or OTP codes
 * through the bound `SmsProviderInterface` adapter (Termii or Mock).
 */
class SendSmsNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var int[] */
    public array $backoff = [10, 30, 120];

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
        public readonly bool $isOtp = false
    ) {
        $this->onQueue('notifications');
    }

    public function handle(SmsProviderInterface $smsProvider): void
    {
        if (trim($this->phone) === '' || trim($this->message) === '') {
            Log::warning('[Job:SendSmsNotification] Skipped empty phone or message');

            return;
        }

        $delivered = $this->isOtp
            ? $smsProvider->sendOtp($this->phone, $this->message)
            : $smsProvider->sendNotification($this->phone, $this->message);

        Log::info('[Job:SendSmsNotification] SMS dispatch result', [
            'phone_suffix' => substr($this->phone, -4),
            'is_otp' => $this->isOtp,
            'delivered' => $delivered,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('[Job:SendSmsNotification] SMS delivery failed after retries', [
            'phone_suffix' => substr($this->phone, -4),
            'is_otp' => $this->isOtp,
            'error' => $exception->getMessage(),
        ]);
    }
}
