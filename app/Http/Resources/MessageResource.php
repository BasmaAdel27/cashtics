<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        if ($this->sender && ($this->sender->hasRole('admin') || $this->sender->hasRole('superadmin'))) {
            $message_from = 'admin';
        } else {
            $message_from = 'user';
        }

        $data = [
            'id' => $this->id,
            'message' => $this->message,
            'message_from' => $message_from,
            'attachments' => $this->getFirstMediaUrl('ticket') ?: "",
            'created_at' => \Carbon\Carbon::parse($this->created_at)->format('d/m/Y - h:i a'),
        ];

        // Sender is who sent this message
        $data['sender'] = [
            'id' => $this->sender?->id,
            'username' => $this->sender?->username,
            'email' => $this->sender?->email,
        ] ?? [];

        // Receiver is dynamically determined based on sender
        $receiver = $this->receiver;
        $data['receiver'] = [
            'id' => $receiver?->id,
            'username' => $receiver?->username,
            'email' => $receiver?->email,
        ] ?? [];

        return $data;
    }
}
