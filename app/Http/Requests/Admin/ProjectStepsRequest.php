<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStep;
use App\Enums\StepStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 프로젝트 단계별 상태·일정, 현재 단계, 진행률 */
class ProjectStepsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'current_step' => ['required', Rule::enum(ProjectStep::class)],
            'progress' => ['required', 'integer', 'between:0,100'],
            'steps' => ['required', 'array'],
        ];

        foreach (ProjectStep::cases() as $step) {
            $key = "steps.{$step->value}";
            $rules["{$key}.status"] = ['required', Rule::enum(StepStatus::class)];
            $rules["{$key}.starts_on"] = ['nullable', 'date'];
            $rules["{$key}.ends_on"] = ['nullable', 'date', "after_or_equal:{$key}.starts_on"];
            $rules["{$key}.completed_on"] = ['nullable', 'date'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'current_step' => '현재 단계',
            'progress' => '진행률',
            'steps.*.status' => '단계 상태',
            'steps.*.starts_on' => '시작일',
            'steps.*.ends_on' => '종료일',
            'steps.*.completed_on' => '완료일',
        ];
    }
}
