<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/** 계정 설정: 이름·연락처·회사·알림·마케팅 수신 */
class AccountUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{9,20}$/'],
            'company' => ['nullable', 'string', 'max:100'],
            'notify_email' => ['nullable', 'boolean'],
            'notify_kakao' => ['nullable', 'boolean'],
            'marketing' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '이름을 입력해 주세요.',
            'name.max' => '이름은 50자 이하로 입력해 주세요.',
            'phone.regex' => '연락처 형식이 올바르지 않습니다. (예: 010-0000-0000)',
            'company.max' => '회사명은 100자 이하로 입력해 주세요.',
        ];
    }
}
