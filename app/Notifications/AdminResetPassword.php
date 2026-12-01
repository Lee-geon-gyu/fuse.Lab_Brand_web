<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** 관리자 비밀번호 재설정 메일 (링크가 관리자 재설정 화면으로 이어짐) */
class AdminResetPassword extends ResetPassword
{
    /** 고객 쪽에서 등록한 전역 toMailUsing 콜백을 타지 않고 관리자용 메일을 만듦 */
    public function toMail($notifiable): MailMessage
    {
        return $this->buildMailMessage($this->resetUrl($notifiable));
    }

    protected function resetUrl($notifiable): string
    {
        return route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('[fuse.lab] 관리자 비밀번호 재설정')
            ->line('관리자 계정의 비밀번호 재설정을 요청하셨습니다.')
            ->action('비밀번호 재설정', $url)
            ->line("이 링크는 {$minutes}분 동안만 사용할 수 있습니다.")
            ->line('요청하지 않으셨다면 이 메일은 무시해 주세요.');
    }
}
