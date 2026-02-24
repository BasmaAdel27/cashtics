<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'celebrity_id' => $this->celebrity_id,
            'user_id' => $this->user_id,
            'celebrity' => $this->whenLoaded('celebrity', function () {
                return [
                    'id' => $this->celebrity->id,
                    'name' => $this->celebrity->name,
                    'username' => $this->celebrity->username,
                    'email' => $this->celebrity->email,
                ];
            }),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'username' => $this->user->username,
                    'email' => $this->user->email,
                ];
            }),
            'special_orders' => $this->whenLoaded('specialOrders', function () {
                return SpecialOrderResource::collection($this->specialOrders);
            }),
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'transaction_id' => $this->transaction_num,
            'status' => $this->status,
            'total_price' => $this->total_price,
            'created_at' => $this->created_at ? $this->created_at->format('Y/m/d-h:i a') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('Y/m/d-h:i a') : null,
        ];
    }
}
