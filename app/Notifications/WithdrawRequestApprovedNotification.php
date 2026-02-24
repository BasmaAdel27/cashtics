<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\WithdrawRequest;

class WithdrawRequestApprovedNotification extends Notification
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
        $commission = '$' . number_format($this->withdrawRequest->commission ?? 0, 2);

        return [
            'type' => 'withdraw_approved',
            'withdraw_request_id' => $this->withdrawRequest->id,
            'amount' => $this->withdrawRequest->amount,
            'commission' => $this->withdrawRequest->commission ?? 0,
            'total_deduct' => $this->withdrawRequest->total_deduct ?? $this->withdrawRequest->amount,
            'pay_method' => $this->withdrawRequest->pay_method,
            'status' => $this->withdrawRequest->status,
            'message' => [
                'en' => "Your withdraw request has been approved. Amount: {$amount} | Commission: {$commission}",
                'ar' => "تمت الموافقة على طلب السحب الخاص بك. المبلغ: {$amount} | العمولة: {$commission}",
            ],
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Withdraw Request Approved')
            ->line('Your withdraw request has been approved.')
            ->line('Amount: $' . number_format($this->withdrawRequest->amount, 2))
            ->line('Payment Method: ' . $this->withdrawRequest->pay_method)
            ->action('View Details', url('/'));
    }
}
