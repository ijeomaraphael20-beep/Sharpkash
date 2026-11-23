<?php

namespace App\Console\Commands;

use App\Jobs\SendSmsNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * SendRemindersCommand (`afripay:send-reminders`)
 *
 * Identifies users with pending email verification or incomplete KYC (kyc_level = 0)
 * registered over 24 hours ago, and dispatches gentle reminder notifications via
 * SMS and email.
 *
 * Environment Variables:
 *   SMS_PROVIDER=mock|termii
 *   MAIL_MAILER, MAIL_FROM_ADDRESS
 */
class SendRemindersCommand extends Command
{
    protected $signature = 'afripay:send-reminders
        {--hours=24 : Minimum account age in hours before sending reminder}
        {--limit=200 : Maximum users to notify per batch}
        {--dry-run : Preview affected users without sending messages}';

    protected $description = 'Send verification and KYC completion reminders to users with pending verification';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subHours($hours);

        $users = User::where('status', 'active')
            ->where('created_at', '<=', $cutoff)
            ->where(function ($query): void {
                $query->whereNull('email_verified_at')
                    ->orWhere('kyc_level', '<', 1);
            })
            ->limit($limit)
            ->get();

        $this->info(sprintf(
            'Found %d user(s) with pending email/KYC verification (cutoff: %s).',
            $users->count(),
            $cutoff->toDateTimeString()
        ));

        $emailCount = 0;
        $smsCount = 0;

        foreach ($users as $user) {
            $needsEmail = $user->email_verified_at === null;
            $needsKyc = (int) $user->kyc_level < 1;

            $reason = match (true) {
                $needsEmail && $needsKyc => 'verify your email and complete your Tier 1 KYC',
                $needsEmail => 'verify your email address',
                default => 'complete your Tier 1 KYC verification',
            };

            $message = "Hi {$user->first_name}, please {$reason} on AfriPay to unlock full wallet, transfer, and crypto features.";

            if ($dryRun) {
                $this->line(" [DRY-RUN] User #{$user->id} ({$user->email}): {$message}");
                continue;
            }

            if (! empty($user->phone)) {
                SendSmsNotification::dispatch((string) $user->phone, $message);
                $smsCount++;
            }

            if (! empty($user->email)) {
                try {
                    Mail::raw($message, static function ($mail) use ($user): void {
                        $mail->to($user->email)
                            ->subject('Complete Your AfriPay Account Verification');
                    });
                    $emailCount++;
                } catch (\Throwable $e) {
                    Log::warning('[Command:afripay:send-reminders] Failed to queue email reminder', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        if (! $dryRun) {
            $this->table(
                ['Channel', 'Queued / Sent'],
                [
                    ['SMS Notifications', $smsCount],
                    ['Email Reminders', $emailCount],
                ]
            );
            Log::info('[Command:afripay:send-reminders] Verification reminders processed', [
                'users_matched' => $users->count(),
                'sms_queued' => $smsCount,
                'emails_sent' => $emailCount,
            ]);
        }

        $this->info('Verification reminders command completed.');

        return self::SUCCESS;
    }
}
