<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** 회원가입 이메일 인증 코드 요청 */
class EmailCodeRequest extends FormRequest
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
        return ['email' => ['required', 'string', 'email', 'max:255']];
    }

    public function messages(): array
    {
        return [
            'email.required' => '이메일을 먼저 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
        ];
    }
}
