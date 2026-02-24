<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\Ticket;

class TicketCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(protected Ticket $ticket)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $title = $this->ticket->title;
        
        return [
            'type' => 'ticket_created',
            'ticket_id' => $this->ticket->id,
            'title' => $title,
            'ticket_number' => $this->ticket->ticketNumber ?? null,
            'user_id' => $this->ticket->user_id,
            'message' => [
                'en' => "New ticket created: {$title}",
                'ar' => "تم إنشاء تذكرة جديدة: {$title}",
            ],
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New support ticket created')
            ->line("A new ticket ({$this->ticket->title}) has been created.")
            ->action('View ticket', url('/'));
    }
}
