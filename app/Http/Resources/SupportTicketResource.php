<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupportTicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'=>$this->id,
            'title'=>$this->title,
            'status'=>$this->status,
            'status_trans'=>trans('api.' . $this->status),
            'created_at'=>Carbon::parse($this->created_at)->format('d/m/Y - h:i a'),
            'last_message'=> $this->lastMessage ? [
                'id' => $this->lastMessage->id,
                'message' => $this->lastMessage->message,
                'message_from' => $this->lastMessage->message_from ?? null,
                'ticket_id' => $this->lastMessage->ticket_id,
                'created_at' => Carbon::parse($this->lastMessage->created_at)->format('d/m/Y - h:i a'),
            ] : null
        ];
    }
}
