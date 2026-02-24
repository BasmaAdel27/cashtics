<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionSpecialOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $specialOrder = $this->specialOrder;
        $type = $specialOrder->service->serviceName->type ?? null;
        $data = [
            'id' => $this->id,
            'status' =>  $this->status,
            'submitted_user' => UserResource::make($this->user),
            'special_order' => SpecialOrderResource::make($specialOrder),
        ];


        if ($type == 'video') {
            $data['user_answer'] = $this->orderAnswer->answer;
        } else {
            $mediaUrl = $this->getFirstMediaUrl('submittedSpecialOrder_img');
            $data['submittedSpecialOrder_img'] = $mediaUrl ? url($mediaUrl) : null;
        }

        return $data;    }
}
