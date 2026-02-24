<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaticPageStepResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        return [
            'id' => $this->id,
            'step_name' => $this->getTranslation('step_name', $locale),
            'step_description' => $this->getTranslation('step_description', $locale),
            'step_order' => $this->step_order,
            'step_icon' => $this->getFirstMediaUrl('step_icon')
                ? url($this->getFirstMediaUrl('step_icon'))
                : null,
        ];
    }
}
