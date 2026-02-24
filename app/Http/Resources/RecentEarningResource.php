<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecentEarningResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        return [
            'name'=>$this->user->username,
            'amount'=>$this->amount,
            'updated_at' => $this->updated_at->diffForHumans(),
            'image'=>url($this->user->getFirstMediaUrl('avatar')),
        ];
    }
}
