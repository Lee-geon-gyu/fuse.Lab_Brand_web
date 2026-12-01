<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Customer\Concerns\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** 비밀번호 재설정 (메일 링크의 토큰) */
class ResetPasswordRequest extends FormRequest
{
    use PasswordRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => $this->newPasswordRules(),
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => '재설정 링크가 올바르지 않습니다. 다시 요청해 주세요.',
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            ...$this->newPasswordMessages(),
        ];
    }
}
