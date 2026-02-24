<?php

namespace App\Http\Resources;

use App\Models\AgeRange;
use App\Models\SubmissionTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $raw = $this->total_amount/$this->total_number ;
        $amount_per_person = floor($raw * 100) / 100;

        $user=auth()->user();
        $ageRange=AgeRange::find($this->ageRange_id);
        $data=[
            'id'=>$this->id,
            'country'=>$this->country->name,
            'social'=>SocialResource::make($this->social),
            'service_name'=>$this->serviceName->name,
            'task_details'=>$this->task_details,
            'task_link'=>$this->task_link,
            'total_number'=>$this->total_number,
            'submission_answers'=>$this->correctSubmissions->count(),
            'submission_percent' => $this->total_number > 0
            ? round(($this->correctSubmissions->count() / $this->total_number) * 100, 2)
            : 0,
            'total_amount'=>$this->total_amount,
            'amount_per_person'=>round($amount_per_person,2),
            'image'=>url($this->serviceName->getFirstMediaUrl('service_img')),
            'min_age'=>$ageRange->min_age,
            'max_age'=>$ageRange->max_age,
            'type'=>$this->serviceName->type,
            'status' => trans('api.'.$this->status),
            'created_at'=>\Carbon\Carbon::parse($this->created_at)->format('d/m/Y - h:i a'),
            'updated_at'=>\Carbon\Carbon::parse($this->updated_at)->format('d/m/Y - h:i a'),
            'is_favorite' => $user
                ? $this->favorites()->where('user_id', $user->id)->exists()
                : false,

        ];
        if ($this->ServiceName->type == 'video')
        {
            $data['question']=$this->question;
            $data['answers']=TaskAnswersResource::collection($this->taskAnswers);
        }
        $data['user']=UserResource::make($this->user);

        return $data;
    }
}
