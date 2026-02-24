<?php

namespace App\Http\Resources;

use App\Models\Social;
use App\Models\SubmissionSpecialOrder;
use App\Models\SubmissionTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RequestResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data= [
            'id' =>$this['id'],
            'task_name' =>$this['task_name'],
            'task_type' => $this['task_type'],
            'created_at' =>$this['created_at'],
            'total_budget'=>$this['total_budget'],
            'earning'=>$this['earning'],
            'status' => $this['status'],
        ];


        return $data;
    }
}
