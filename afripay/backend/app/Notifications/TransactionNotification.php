<?php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransactionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Transaction $transaction,
        public readonly string $eventType = 'completed',
        public readonly string $note = ''
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tx       = $this->transaction;
        $amount   = number_format((float) $tx->amount, 2);
        $currency = $tx->currency_code;
        $title    = $this->getTitle();

        $mail = (new MailMessage)
            ->subject("SharpKash: {$title} ({$tx->reference})")
            ->greeting("Hello {$notifiable->first_name},")
            ->line($this->getSummaryMessage($amount, $currency))
            ->line("Reference: {$tx->reference}")
            ->line("Type: " . strtoupper(str_replace('_', ' ', $tx->type)))
            ->line("Status: " . strtoupper($tx->status));

        if ($this->note !== '') {
            $mail->line("Details: {$this->note}");
        }

        return $mail
            ->action('View Transaction', config('app.frontend_url') . '/transactions')
            ->line('Thank you for using SharpKash.');
    }

    public function toArray(object $notifiable): array
    {
        $tx = $this->transaction;

        return [
            'title'          => $this->getTitle(),
            'message'        => $this->getSummaryMessage(number_format((float) $tx->amount, 2), $tx->currency_code),
            'event_type'     => $this->eventType,
            'transaction_id' => $tx->id,
            'reference'      => $tx->reference,
            'type'           => $tx->type,
            'amount'         => (string) $tx->amount,
            'fee'            => (string) $tx->fee,
            'currency_code'  => $tx->currency_code,
            'status'         => $tx->status,
            'note'           => $this->note ?: null,
        ];
    }

    private function getTitle(): string
    {
        return match ($this->eventType) {
            'deposit_received'     => 'Deposit Credited',
            'withdrawal_processed' => 'Withdrawal Processed',
            'failed'               => 'Transaction Failed',
            default                => 'Transaction Completed',
        };
    }

    private function getSummaryMessage(string $amount, string $currency): string
    {
        return match ($this->eventType) {
            'deposit_received'     => "Your deposit of {$currency} {$amount} has been credited to your wallet.",
            'withdrawal_processed' => "Your withdrawal of {$currency} {$amount} has been processed.",
            'failed'               => "Your transaction of {$currency} {$amount} could not be completed.",
            default                => "Your transaction of {$currency} {$amount} has been completed.",
        };
    }
}
