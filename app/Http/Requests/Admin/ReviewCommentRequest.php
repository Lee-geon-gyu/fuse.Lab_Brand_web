<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 고객 의견 처리: 반영 완료(resolved) 또는 되돌리기(sent) */
class ReviewCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in([CommentStatus::Resolved->value, CommentStatus::Sent->value])]];
    }
}
