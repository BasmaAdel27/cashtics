<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'ticket_number' => $this->ticketNumber,
            'department' => $this->ticketDepartment?->name,
            'department_id' => $this->department_id,
            'status' => $this->status,
            'status_label' => trans('api.' . $this->status),
            'messages' => MessageResource::collection($this->messages),
            'attachments' => $this->messages->flatMap(function ($message) {
                return $message->getMedia('ticket')->map(fn ($media) => $media->getUrl());
            })->filter()->values()->all(),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
        return $data;
    }
}
