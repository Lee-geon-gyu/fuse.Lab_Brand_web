<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** 비밀번호 찾기: 재설정 링크를 받을 이메일 */
class ForgotPasswordRequest extends FormRequest
{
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
        return ['email' => ['required', 'string', 'email']];
    }

    public function messages(): array
    {
        return [
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
        ];
    }
}
