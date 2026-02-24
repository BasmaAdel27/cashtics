<?php

namespace App\Http\Resources;

use App\Models\Social;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceNameResource extends JsonResource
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
            'service_name'=>$this->name,
            'type'=>$this->type,
            'img'=>url($this->getFirstMediaUrl('service_img'))
        ];
    }
}
