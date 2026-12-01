<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 관리자 가입 승인 안내 */
class AdminAccountApproved extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[fuse.lab] 관리자 계정이 승인되었습니다')
            ->line('관리자 가입이 승인되었습니다. 이제 로그인할 수 있습니다.')
            ->action('관리자 로그인', route('admin.login'));
    }
}
