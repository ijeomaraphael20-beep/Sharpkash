<?php

namespace App\Notifications;

use App\Models\KycVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KycNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly KycVerification $verification,
        public readonly string $status,
        public readonly ?string $reason = null
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->status === 'approved';
        $subject  = $approved
            ? "SharpKash: KYC Level {$this->verification->level} Approved"
            : "SharpKash: KYC Verification Update";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->first_name},");

        if ($approved) {
            $mail->line("Congratulations! Your KYC Level {$this->verification->level} verification has been approved.")
                 ->line('Your transaction limits have been upgraded.');
        } else {
            $mail->line("Your KYC Level {$this->verification->level} submission was not approved.")
                 ->line('Reason: ' . ($this->reason ?: 'Submitted documents could not be verified.'))
                 ->line('Please review your documents and resubmit.');
        }

        return $mail->action('Go to KYC Settings', config('app.frontend_url') . '/settings');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'           => $this->status === 'approved' ? 'KYC Approved' : 'KYC Verification Update',
            'message'         => $this->status === 'approved'
                ? "Your KYC Level {$this->verification->level} verification has been approved."
                : "Your KYC Level {$this->verification->level} verification was rejected: " . ($this->reason ?? 'Please resubmit.'),
            'kyc_id'          => $this->verification->id,
            'level'           => $this->verification->level,
            'status'          => $this->status,
            'reason'          => $this->reason,
        ];
    }
}
