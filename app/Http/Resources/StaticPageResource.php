<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaticPageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rules = [
            'id'        => $this->id,
            'slug'      => $this->slug,
            'name'      => $this->name,
            'title'     => $this->title,
            'content'   => $this->content,
            'image'     => $this->getFirstMediaUrl('static_page')
                ? url($this->getFirstMediaUrl('static_page'))
                : null,
            'created_at'=> $this->created_at
                ? $this->created_at->format('d/m/Y - h:i a')
                : null,
        ];

        if ($this->slug === 'how-works') {
            $rules['steps'] = StaticPageStepResource::collection($this->whenLoaded('steps', $this->steps));
        }

        return $rules;
    }

}
