<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 포트폴리오 목록 일괄 노출·숨김·삭제 */
class PortfolioBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['show', 'hide', 'delete'])],
            'selected' => ['required', 'array', 'min:1'],
            'selected.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.*' => '처리 방법을 선택해 주세요.',
            'selected.required' => '처리할 포트폴리오를 선택해 주세요.',
            'selected.min' => '처리할 포트폴리오를 선택해 주세요.',
        ];
    }
}
