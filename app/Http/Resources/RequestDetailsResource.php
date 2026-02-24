<?php

namespace App\Http\Resources;

use App\Models\OrderAnswer;
use App\Models\SubmissionSpecialOrder;
use App\Models\SubmissionTask;
use App\Models\TaskAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [];

        if ($this['type'] === 'Ordinary') {
            $data = [
                'id' => $this['task']->id,
                'type' => $this['type'],
                'service_name' => $this['task']->ServiceName->name ?? null,
                'details' => $this['task']->task_details ?? null,
                'link' => $this['task']->task_link ?? null,
                'platform' => $this['task']->social->name ?? null,
                'country' => $this['task']->country->name ?? null,
                'age_range' => AgeRangeResource::make($this['task']->ageRange),
                'budget' => $this['task']->total_amount,
            ];

            if (isset($this['submissions_paginated'])) {
                $data['service_providers'] = [
                    'data' => ServiceProviderResource::collection($this['submissions_paginated']->items()),
                    'meta' => [
                        'total' => $this['submissions_paginated']->total(),
                        'from' => $this['submissions_paginated']->firstItem(),
                        'to' => $this['submissions_paginated']->lastItem(),
                        'count' => $this['submissions_paginated']->count(),
                        'per_page' => $this['submissions_paginated']->perPage(),
                        'current_page' => $this['submissions_paginated']->currentPage(),
                        'last_page' => $this['submissions_paginated']->lastPage()
                    ],

                ];
            } else {
                $data['service_providers'] = [];
            }
        } else {
            $data = [
                'id' => $this['special_order']->id,
                'type' => $this['type'],
                'service_name' => $this['special_order']->service->serviceName->name ?? null,
                'details' => $this['special_order']->details ?? null,
                'link' => $this['special_order']->link ?? null,
                'platform' => $this['special_order']->service->social->name ?? null,
                'budget' => $this['special_order']->service->price,
            ];

            if ($this['special_order']->submissionSpecialOrder != null) {
                $data['service_provider'] = ServiceProviderSpecialOrderResource::make($this['special_order']->submissionSpecialOrder);
            } else {
                $data['service_provider'] = [];
            }
        }

        return $data;
    }
}
