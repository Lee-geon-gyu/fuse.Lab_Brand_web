<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** 관리자 가입: 승인 코드가 맞으면 바로 쓸 수 있는 관리자 계정이 만들어짐 */
class AuthSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'approval_code' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                $code = (string) config('admin.signup_code');

                if ($code === '' || ! hash_equals($code, (string) $value)) {
                    $fail('승인 코드가 올바르지 않습니다.');
                }
            }],
            'login_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_]{4,30}$/', 'unique:users,login_id'],
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'approval_code.required' => '승인 코드를 입력해 주세요.',
            'login_id.required' => 'ID 를 입력해 주세요.',
            'login_id.regex' => 'ID 는 영문·숫자·밑줄(_) 4~30자로 입력해 주세요.',
            'login_id.unique' => '이미 사용 중인 ID 입니다.',
            'name.required' => '이름을 입력해 주세요.',
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'email.unique' => '이미 사용 중인 이메일입니다.',
            'password.required' => '비밀번호를 입력해 주세요.',
            'password.min' => '비밀번호는 8자 이상이어야 합니다.',
            'password.letters' => '비밀번호에 영문을 포함해 주세요.',
            'password.numbers' => '비밀번호에 숫자를 포함해 주세요.',
            'password_confirmation.required' => '비밀번호를 한 번 더 입력해 주세요.',
            'password_confirmation.same' => '비밀번호가 일치하지 않습니다.',
        ];
    }
}
