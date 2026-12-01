<?php

namespace App\Http\Requests\Customer;

use App\Enums\DeviceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 최종 검수 오류 신고 */
class IssueReportRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'device' => ['required', Rule::enum(DeviceType::class)],
            'page' => ['nullable', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => '제목', 'device' => '기기', 'page' => '페이지', 'body' => '내용'];
    }
}
