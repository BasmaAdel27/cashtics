<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data= [
            'total_balance'=> $this->total_balance ? round($this->total_balance->amount, 2) : 0,
            'pending_balance'=>$this->pending_balance ?round($this->pending_balance, 2): 0,
            'withdrawable_profit'=>round($this->withdrawable_profit,2) ?? 0,
        ];

        return $data;
    }
}
