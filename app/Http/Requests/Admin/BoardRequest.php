<?php

namespace App\Http\Requests\Admin;

use App\Enums\BoardType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 게시판 추가 (키·이름·유형) */
class BoardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/', Rule::unique('boards', 'key')],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in([BoardType::List->value, BoardType::Table->value])],
        ];
    }

    public function messages(): array
    {
        return [
            'key.required' => '게시판 키를 입력해 주세요.',
            'key.regex' => '키는 영문 소문자·숫자·- 만 쓸 수 있습니다.',
            'key.unique' => '이미 사용 중인 키입니다.',
            'key.max' => '키는 50자 이하로 입력해 주세요.',
            'name.required' => '게시판 이름을 입력해 주세요.',
            'name.max' => '이름은 100자 이하로 입력해 주세요.',
            'type.*' => '유형을 선택해 주세요.',
        ];
    }
}
