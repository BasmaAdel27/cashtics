<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LandingPageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
               'home' => $this->home ? StaticPageResource::make($this->home) : null,
               'about_cashtics' => $this->about_cashtics ? StaticPageResource::make($this->about_cashtics) : null,
               'how_works' => $this->how_works ? StaticPageResource::make($this->how_works) : null,

               'withdrawal_methods' => $this->withdrawal_methods
                   ? WithdrawMethodResource::collection($this->withdrawal_methods)
                   : [],

               'recent_earnings' => $this->recent_earnings
                   ? RecentEarningResource::collection($this->recent_earnings)
                   : [],

               'total_cashed_out' => $this->total_cashed_out ?? 0,
           ];
    }
}
