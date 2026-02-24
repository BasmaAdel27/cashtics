<?php

namespace App\Http\Resources;

use App\Models\SpecialOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpecialOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $count_specialOrder=SpecialOrder::where('order_id',$this->order->id)->where('service_id',$this->service->id)->count();
       $user=User::where('id',$this->order->user_id)->first();
        $data= [
            'id'=>$this->id,
            'client_name'=>$user->username,
            'service'=>ServiceResource::make($this->service),
            'details'=>$this->details,
            'price_after_commission'=>$this->price_after_commission,
            'link'=>$this->link,
            'files'      => $this->getMedia('special_orders')->map(function ($media) {
                return [
                    'id'  => $media->id,
                    'url' => $media->getUrl(),
                ];
            }),
            'status'=>trans('api.'.$this->status),
            'created_at' => $this->created_at ? $this->created_at->format('Y/m/d-h:i a') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('Y/m/d-h:i a') : null,

        ];

        if ($this->question !== null) {
            $data['question']=$this->question;
            $data['answers']=SpecialOrderAnswerResource::collection($this->answers);
        }
        return $data;
    }
}
