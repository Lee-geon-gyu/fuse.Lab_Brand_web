<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 확인 완료·이대로 승인·최종 승인(approve) 또는 수정 요청 보내기(request_changes) */
class ReviewDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->user()->can('respond', $this->route('project')), 404);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'request_changes'])],
            'overall_comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
