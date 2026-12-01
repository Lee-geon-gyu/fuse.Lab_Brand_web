<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 산출물 추가: 파일 업로드 또는 외부 링크 */
class ProjectFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'step_no' => ['nullable', Rule::enum(ProjectStep::class)],
            'kind' => ['nullable', 'string', 'max:20'],
            'file' => ['nullable', 'file', 'max:51200', 'required_without:url', 'prohibits:url'],
            'url' => ['nullable', 'url', 'max:255', 'required_without:file'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => '제목', 'step_no' => '단계', 'kind' => '형식', 'file' => '파일', 'url' => '외부 링크'];
    }

    public function messages(): array
    {
        return [
            'file.required_without' => '파일을 올리거나 외부 링크를 입력해 주세요.',
            'url.required_without' => '파일을 올리거나 외부 링크를 입력해 주세요.',
            'file.prohibits' => '파일과 외부 링크 중 하나만 입력해 주세요.',
            'file.max' => '파일은 50MB 이하만 올릴 수 있습니다.',
        ];
    }
}
