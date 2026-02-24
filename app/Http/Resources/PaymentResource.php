<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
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
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'transaction_id' => $this->transaction_id,
            'payment_intent_id' => $this->payment_intent_id,
            'stripe_charge_id' => $this->stripe_charge_id,
            'refunded' => $this->refunded ?? false,
            'refund_amount' => $this->refund_amount,
            'refund_reason' => $this->refund_reason,
            'created_at' => $this->created_at ? $this->created_at->format('Y/m/d-h:i a') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('Y/m/d-h:i a') : null,
        ];
    }
}
