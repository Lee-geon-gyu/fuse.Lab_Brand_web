<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** 게시판 이름 변경 */
class BoardRenameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }

    public function messages(): array
    {
        return [
            'name.required' => '게시판 이름을 입력해 주세요.',
            'name.max' => '이름은 100자 이하로 입력해 주세요.',
        ];
    }
}
