<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryRequest extends FormRequest
{
    /** 검증에 실패한 일반(비 JSON) 폼 제출은 메인의 문의 영역으로 되돌림 */
    protected $redirect = '/#contact';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-() ]{7,30}$/'],
            'company' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'string', 'max:100'],
            'schedule' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:5000'],
            'privacy' => ['accepted'],
            // 봇이 채우는 숨김 칸 (컨트롤러에서 걸러 냄)
            'website' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => '이름을 입력해 주세요.',
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'phone.required' => '연락처를 입력해 주세요.',
            'phone.regex' => '연락처는 숫자와 - + ( ) 만 사용해 7자 이상 입력해 주세요.',
            'message.required' => '프로젝트 내용을 입력해 주세요.',
            'privacy.accepted' => '개인정보 수집·이용에 동의해 주세요.',
            '*.max' => ':max자 이내로 입력해 주세요.',
        ];
    }
}
