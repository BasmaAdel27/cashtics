<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

   public $user;
   public $status;
    public function __construct(User $user, string $status)
    {
        $this->user = $user;
        $this->status = $status; // 'blocked' or 'unblocked'
    }


    /**
     * Get the message envelope.
     */



    public function content(): Content
    {
        return new Content(
            view: 'emails.user_status',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
