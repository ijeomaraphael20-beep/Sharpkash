<?php

namespace App\Services;

use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportService
{
    public function createTicket(User $user, array $data): SupportTicket
    {
        return DB::transaction(function () use ($user, $data) {
            $ticket = SupportTicket::create([
                'uuid'     => (string) Str::uuid(),
                'user_id'  => $user->id,
                'subject'  => $data['subject'],
                'category' => $data['category'] ?? 'general',
                'status'   => 'open',
                'priority' => $data['priority'] ?? 'normal',
            ]);

            SupportMessage::create([
                'ticket_id'   => $ticket->id,
                'sender_id'   => $user->id,
                'message'     => $data['message'] ?? $data['description'],
                'attachments' => $data['attachments'] ?? null,
                'is_internal' => false,
            ]);

            return $ticket->load('messages.sender');
        });
    }

    public function reply(SupportTicket $ticket, User $sender, string $message, ?array $attachments = null, bool $isInternal = false): SupportMessage
    {
        $msg = SupportMessage::create([
            'ticket_id'   => $ticket->id,
            'sender_id'   => $sender->id,
            'message'     => $message,
            'attachments' => $attachments,
            'is_internal' => $isInternal && $sender->is_admin,
        ]);

        if ($ticket->status === 'closed') {
            $ticket->status = 'open';
            $ticket->save();
        } elseif ($sender->is_admin && $ticket->status === 'open') {
            $ticket->status = 'pending';
            $ticket->save();
        }

        return $msg->load('sender');
    }

    public function close(SupportTicket $ticket): SupportTicket
    {
        $ticket->status = 'closed';
        $ticket->save();
        return $ticket->fresh();
    }
}
