<?php

namespace App\Notifications\Customer;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * 비밀번호 설정·재설정 메일 (비밀번호 찾기, 관리자가 프로젝트에 고객을 지정할 때의 초대 메일 공용)
 */
class ResetPasswordMessage
{
    public static function make(string $url): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('[fuse.lab] 비밀번호 설정 안내')
            ->greeting('안녕하세요.')
            ->line('fuse.lab 고객 포털의 비밀번호를 새로 정하는 링크입니다. 프로젝트 초대 메일로 받으셨다면 이 링크에서 처음 비밀번호를 정하세요.')
            ->action('비밀번호 설정하기', $url)
            ->line("이 링크는 {$minutes}분 동안만 쓸 수 있습니다.")
            ->line('요청하지 않으셨다면 이 메일은 무시하셔도 됩니다.')
            ->salutation('fuse.lab');
    }
}
