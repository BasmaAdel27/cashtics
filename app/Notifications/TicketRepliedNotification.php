<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Str;

class TicketRepliedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Ticket $ticket, protected TicketMessage $message)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $messageText = Str::limit($this->message->message, 200);
        
        return [
            'type' => 'ticket_replied',
            'ticket_id' => $this->ticket->id,
            'message_id' => $this->message->id,
            'message_text' => $messageText,
            'sender_id' => $this->message->sender_id,
            'message' => [
                'en' => "New reply on your ticket: {$messageText}",
                'ar' => "رد جديد على تذكرتك: {$messageText}",
            ],
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New reply on support ticket')
            ->line('There is a new reply on the ticket: ' . $this->ticket->title)
            ->action('View ticket', url('/'));
    }
}
