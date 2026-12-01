<?php

namespace App\Http\Requests\Customer\Concerns;

use Illuminate\Validation\Rules\Password;

/** 고객 비밀번호 규칙: 영문 · 숫자 · 특수문자 포함 8자 이상 */
trait PasswordRules
{
    /** @return list<mixed> */
    protected function newPasswordRules(): array
    {
        return ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()->symbols()];
    }

    /** @return array<string, string> */
    protected function newPasswordMessages(string $field = 'password', string $confirmation = 'password_confirmation'): array
    {
        return [
            "{$field}.required" => '비밀번호를 입력해 주세요.',
            "{$field}.min" => '비밀번호는 8자 이상이어야 합니다.',
            "{$field}.max" => '비밀번호는 72자 이하로 입력해 주세요.',
            "{$field}.letters" => '비밀번호에 영문을 포함해 주세요.',
            "{$field}.numbers" => '비밀번호에 숫자를 포함해 주세요.',
            "{$field}.symbols" => '비밀번호에 특수문자를 포함해 주세요.',
            "{$confirmation}.required" => '비밀번호 확인을 입력해 주세요.',
            "{$confirmation}.same" => '비밀번호가 일치하지 않습니다.',
        ];
    }
}
