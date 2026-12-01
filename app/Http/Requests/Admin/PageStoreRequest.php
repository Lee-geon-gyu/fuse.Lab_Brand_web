<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** 서브페이지 만들기: 이름 + 주소(/page/ 뒤) */
class PageStoreRequest extends FormRequest
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:50', 'regex:'.self::SLUG_PATTERN, 'unique:pages,key'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['title' => '이름', 'slug' => '주소'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => '주소는 영문 소문자·숫자·하이픈(-)만 쓸 수 있습니다.',
            'slug.unique' => '이미 쓰는 주소입니다.',
        ];
    }
}
