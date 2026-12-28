<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Customer\Concerns\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;

/** 비밀번호 변경. 간편 로그인만 쓰던 계정(비밀번호 없음)은 현재 비밀번호 없이 새로 설정 */
class AccountPasswordRequest extends FormRequest
{
    use PasswordRules;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** 검증에 실패하면 비밀번호 폼 위치로 돌아감 */
    protected function getRedirectUrl(): string
    {
        return route('customer.account.edit').'#password';
    }

    public function rules(): array
    {
        return [
            'current_password' => $this->user()?->password === null ? ['nullable'] : ['required', 'current_password'],
            'password' => [...$this->newPasswordRules(), 'different:current_password'],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => '현재 비밀번호를 입력해 주세요.',
            'current_password.current_password' => '현재 비밀번호가 올바르지 않습니다.',
            'password.different' => '현재 비밀번호와 다른 비밀번호를 정해 주세요.',
            ...$this->newPasswordMessages(),
        ];
    }
}
