<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmittedTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $task = $this->task;
        $type = $task->ServiceName->type ?? null;
        $data = [
            'id' => $this->id,
            'status' =>  $this->status,
            'submitted_user' => UserResource::make($this->user),
            'task' => TaskResource::make($task),
            'is_submitted'=>$this->is_submitted,
            'created_at'=>\Carbon\Carbon::parse($this->created_at)->format('d/m/Y - h:i a')
        ];


        if ($type == 'video') {
            $data['user_answer'] = $this->taskAnswer->answer;
        } else {
            $mediaUrl = $this->getFirstMediaUrl('submittedTask_img');
            $data['submittedTask_img'] = $mediaUrl ? url($mediaUrl) : null;
        }

        return $data;
    }

}
