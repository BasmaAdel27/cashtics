<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawBalanceRequestResource extends JsonResource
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
            'pay_method'=>$this->pay_method,
            'amount'=>$this->amount,
            'status'=> $this->status,
            'created_at' => $this->created_at ? $this->created_at->format('Y/m/d-h:i a') : null,


        ];
    }
}
