<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\WithdrawRequest;

class WithdrawRequestRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(protected WithdrawRequest $withdrawRequest)
    {
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $amount = '$' . number_format($this->withdrawRequest->amount, 2);

        return [
            'type' => 'withdraw_rejected',
            'withdraw_request_id' => $this->withdrawRequest->id,
            'amount' => $this->withdrawRequest->amount,
            'pay_method' => $this->withdrawRequest->pay_method,
            'status' => $this->withdrawRequest->status,
            'message' => [
                'en' => "Your withdraw request has been rejected. Amount: {$amount} has been refunded.",
                'ar' => "تم رفض طلب السحب الخاص بك. تم استرداد المبلغ {$amount}.",
            ],
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Withdraw Request Rejected')
            ->line('Your withdraw request has been rejected.')
            ->line('Amount: $' . number_format($this->withdrawRequest->amount, 2))
            ->line('Payment Method: ' . $this->withdrawRequest->pay_method)
            ->action('View Details', url('/'));
    }
}
