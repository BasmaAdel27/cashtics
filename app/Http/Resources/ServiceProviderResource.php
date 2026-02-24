<?php

namespace App\Http\Resources;

use App\Models\OrderAnswer;
use App\Models\TaskAnswer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceProviderResource extends JsonResource
{



    public function toArray(Request $request): array
    {
        $user=$this->user;
            $socialName = ucfirst(json_decode($this->task->social->getRawOriginal('name'), true)['en'] ?? '');
            $accountLink = optional($user->socialLinks)->firstWhere('social_name', $socialName)?->social_link;
            $data = [
                'id'       => $this->id,
                'user'     => $user->username ?? null,
                'country'  => $user->country->name ?? null,
                'flag'     => $this->flag,
                'account_link'=>$accountLink,
                'confirmation_link_img'=>$this->answer_id === null
                    ? $this->getImageConfirmationUrl('submittedTask_img')
                    : $this->getAnswerConfirmation(TaskAnswer::class, 'task_id'),
            ];


        return $data;
    }
    protected function getImageConfirmationUrl(string $mediaCollection, string $key = 'confirmation'): ?string
    {
        $mediaUrl = $this->getFirstMediaUrl($mediaCollection);
        return $mediaUrl ? url($mediaUrl) : null;
    }

    protected function getAnswerConfirmation(string $answerModel, string $foreignKey): string
    {
        $correctAnswer = $answerModel::where($foreignKey, $this->{$foreignKey})
            ->where('correct', true)
            ->first();

        return ($correctAnswer && $correctAnswer->id == $this->answer_id)
            ? trans('api.correct')
            : trans('api.wrong');
    }

}
