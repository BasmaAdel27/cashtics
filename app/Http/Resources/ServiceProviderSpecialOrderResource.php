<?php

namespace App\Http\Resources;

use App\Models\OrderAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceProviderSpecialOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => optional($this->user)->username,
            'country' => optional($this->user->country)->name,
            'flag' => $this->flag,
            'account_link' => $this->specialOrder->service->provider_account ?? null,
            'confirmation_link_img' => $this->answer_id === null
                ? $this->getImageConfirmationUrl( 'submittedSpecialOrder_img')
                : $this->getAnswerConfirmation( OrderAnswer::class, 'special_order_id'),
        ];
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
