<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Blade 소스 저장. 대상 파일이 페이지의 편집 가능 목록에 있는지는 PageSourceEditor 가 확인 */
class PageSourceRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'string', 'max:255'],
            'source' => ['required', 'string', 'max:'.(int) config('pages.code_max')],
            'hash' => ['nullable', 'string', 'size:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['file' => '파일', 'source' => '소스'];
    }
}
