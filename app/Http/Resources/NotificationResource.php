<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = $this->data;
        $locale = app()->getLocale();

        // Get message from stored translations or fallback to dynamic generation
        $message = $data['message'][$locale] ?? $data['message']['en'] ?? $this->getTranslatedMessage($data['type'] ?? null, $data);
        $title = $this->getNotificationTitle($data['type'] ?? null, $locale);

        return [
            'id' => $this->id,
            'type' => $data['type'] ?? null,
            'title' => $title,
            'data' => $data,
            'message' => $message,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at ? $this->created_at->format('d/m/Y - h:i a') : null,
        ];
    }

    private function getTranslatedMessage($type, $data): string
    {
        return match ($type) {
            'withdraw_approved' => __('api.withdraw_request_approved', [
                'amount' => '$' . number_format($data['amount'] ?? 0, 2),
                'commission' => '$' . number_format($data['commission'] ?? 0, 2),
            ]),
            'withdraw_rejected' => __('api.withdraw_request_rejected', [
                'amount' => '$' . number_format($data['amount'] ?? 0, 2),
            ]),
            'ticket_created' => __('api.ticket_created_notification', [
                'title' => $data['title'] ?? '',
            ]),
            'ticket_replied' => __('api.ticket_replied_notification', [
                'message' => $data['message'] ?? '',
            ]),
            default => __('api.new_notification'),
        };
    }

    private function getNotificationTitle($type, $locale): string
    {
        $titles = [
            'withdraw_approved' => [
                'en' => 'Withdrawal Approved',
                'ar' => 'تمت الموافقة على السحب',
            ],
            'withdraw_rejected' => [
                'en' => 'Withdrawal Rejected',
                'ar' => 'تم رفض السحب',
            ],
            'ticket_created' => [
                'en' => 'New Support Ticket',
                'ar' => 'تذكرة دعم جديدة',
            ],
            'ticket_replied' => [
                'en' => 'Ticket Reply',
                'ar' => 'رد على التذكرة',
            ],
        ];

        return $titles[$type][$locale] ?? $titles[$type]['en'] ?? __('api.new_notification');
    }
}
