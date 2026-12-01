<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** 메일 링크로 들어온 관리자 비밀번호 재설정 */
class AuthPasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => '이메일을 입력해 주세요.',
            'password.required' => '새 비밀번호를 입력해 주세요.',
            'password.min' => '비밀번호는 8자 이상이어야 합니다.',
            'password.letters' => '비밀번호에 영문을 포함해 주세요.',
            'password.numbers' => '비밀번호에 숫자를 포함해 주세요.',
            'password_confirmation.required' => '비밀번호를 한 번 더 입력해 주세요.',
            'password_confirmation.same' => '비밀번호가 일치하지 않습니다.',
        ];
    }
}
