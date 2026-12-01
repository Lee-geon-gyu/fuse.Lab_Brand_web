<?php

namespace App\Http\Requests\Customer;

use App\Enums\MaintenanceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 유지보수 요청 보내기 */
class MaintenanceStoreRequest extends FormRequest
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
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['string', Rule::enum(MaintenanceType::class)],
            'page_url' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:10240'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['types' => '요청 유형', 'page_url' => '페이지 주소', 'body' => '요청 내용', 'attachments' => '첨부 파일', 'attachments.*' => '첨부 파일'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'types.required' => '요청 유형을 하나 이상 선택해 주세요.',
            'types.min' => '요청 유형을 하나 이상 선택해 주세요.',
            'attachments.max' => '첨부 파일은 5개까지 올릴 수 있습니다.',
            'attachments.*.max' => '첨부 파일은 10MB 이하만 올릴 수 있습니다.',
            'attachments.*.mimes' => '이미지(jpg, png, webp, gif)와 pdf 파일만 첨부할 수 있습니다.',
        ];
    }
}
