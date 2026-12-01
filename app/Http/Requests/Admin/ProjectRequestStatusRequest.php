<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 오류 신고·유지보수 요청의 처리 상태 변경 */
class ProjectRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(RequestStatus::class)]];
    }
}
