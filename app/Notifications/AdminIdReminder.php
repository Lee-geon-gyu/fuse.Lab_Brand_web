<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** 관리자 ID 찾기: 가입한 이메일로 로그인 ID 를 알려 줌 */
class AdminIdReminder extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $id = $notifiable->login_id ?: $notifiable->email;

        return (new MailMessage)
            ->subject('[fuse.lab] 관리자 ID 안내')
            ->line('관리자 로그인 ID 를 안내해 드립니다.')
            ->line("ID: {$id}")
            ->action('관리자 로그인', route('admin.login'))
            ->line('요청하지 않으셨다면 이 메일은 무시해 주세요.');
    }
}
