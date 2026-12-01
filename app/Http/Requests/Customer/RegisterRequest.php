<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Customer\Concerns\PasswordRules;
use App\Services\Customer\RegisterEmailCode;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** 고객 회원가입: 이름·이메일(인증 코드)·비밀번호·연락처·회사(선택)·약관 동의 */
class RegisterRequest extends FormRequest
{
    use PasswordRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
            'email_code' => preg_replace('/\s+/', '', (string) $this->input('email_code')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (app(RegisterEmailCode::class)->isTaken((string) $value)) {
                    $fail('이미 가입된 이메일입니다. 로그인해 주세요.');
                }
            }],
            'email_code' => ['required', 'digits:6'],
            'password' => $this->newPasswordRules(),
            'password_confirmation' => ['required', 'same:password'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{9,20}$/'],
            'company' => ['nullable', 'string', 'max:100'],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
            'marketing' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['email', 'email_code'])) {
                return;
            }

            $codes = app(RegisterEmailCode::class);

            if ($codes->tooManyAttempts($this->input('email'))) {
                $validator->errors()->add('email_code', '인증 시도가 너무 많습니다. 인증 코드를 다시 요청해 주세요.');
            } elseif (! $codes->verify($this->input('email'), $this->input('email_code'))) {
                $validator->errors()->add('email_code', '인증 코드가 올바르지 않거나 만료되었습니다.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => '이름을 입력해 주세요.',
            'name.max' => '이름은 50자 이하로 입력해 주세요.',
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'email_code.required' => '이메일로 받은 인증 코드를 입력해 주세요.',
            'email_code.digits' => '인증 코드는 숫자 6자리입니다.',
            'phone.required' => '연락처를 입력해 주세요.',
            'phone.regex' => '연락처 형식이 올바르지 않습니다. (예: 010-0000-0000)',
            'company.max' => '회사명은 100자 이하로 입력해 주세요.',
            'terms.accepted' => '이용약관에 동의해 주세요.',
            'privacy.accepted' => '개인정보 수집 · 이용에 동의해 주세요.',
            ...$this->newPasswordMessages(),
        ];
    }
}
