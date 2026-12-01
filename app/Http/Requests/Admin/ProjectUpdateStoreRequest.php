<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStep;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 프로젝트 업데이트(진행 소식) 추가 */
class ProjectUpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'step_no' => ['required', Rule::enum(ProjectStep::class)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['step_no' => '단계', 'title' => '제목', 'body' => '내용'];
    }
}
