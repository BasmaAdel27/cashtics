<?php

namespace App\Http\Resources;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CountryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cities=City::where('country_id',$this->id)->where('status',true)->get();
        return [
            'id'=>$this->id,
            'emoji'=>$this->emoji,
            'name'=>$this->name,
            'cities'=>CityResource::collection($cities)
        ];
    }
}
