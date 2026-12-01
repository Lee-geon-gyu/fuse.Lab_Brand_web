<?php

namespace App\Http\Requests\Admin;

use App\Enums\InquiryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 견적문의 상태·관리자 메모 저장 */
class InquiryUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'admin_memo' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => '상태를 선택해 주세요.',
            'status.enum' => '올바른 상태를 선택해 주세요.',
            'admin_memo.max' => '관리자 메모는 5,000자 이하로 입력해 주세요.',
        ];
    }
}
