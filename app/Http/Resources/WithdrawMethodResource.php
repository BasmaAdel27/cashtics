<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawMethodResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data= [
            'id'=>$this->id,
            'name'=>$this->name,
            'min_limit'=>$this->min_limit,
            'commission_percent'=>$this->commission_percent,
        ];

        if ($this->name == 'Binance USDT'){
            $data['network_address']=$this->network_address;
            $data['currency_type']=$this->currency_type;
        }

        $data['withdraw_icon']=url($this->getFirstMediaUrl('withdraw_icon'));
        return $data;
    }
}
