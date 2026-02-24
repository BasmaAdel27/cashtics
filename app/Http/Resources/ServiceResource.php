<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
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
//            'platform'=>SocialResource::make($this->social),
            'service_name'=>ServiceNameResource::make($this->serviceName),
            'provider_account'=>$this->provider_account,
            'service_details'=>$this->service_details,
            'image'=>url($this->getFirstMediaUrl('services')),
            'price'=>$this->price,
            'created_at' => $this->created_at ? $this->created_at->format('Y/m/d-h:i a') : null,

//            'celebrity'=>UserResource::make($this->celebrity)
        ];
    }
}
