<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/** 최종 검수 체크리스트 항목 체크·해제 */
class ChecklistToggleRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless($this->user()->can('respond', $this->route('project')), 404);

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['checked' => ['required', 'boolean']];
    }
}
