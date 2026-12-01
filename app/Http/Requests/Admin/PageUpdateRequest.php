<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use App\Services\Pages\SlotScanner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** 서브페이지 편집 저장 (문구·HTML·CSS·JS·설정). 소스 파일 저장은 PageSourceRequest */
class PageUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Page $page */
        $page = $this->route('page');
        $codeMax = (int) config('pages.code_max');

        $rules = [
            'title' => ['required', 'string', 'max:100'],
            'html' => ['nullable', 'string', 'max:'.$codeMax],
            'css' => ['nullable', 'string', 'max:'.$codeMax],
            'js' => ['nullable', 'string', 'max:'.$codeMax],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'slots' => ['nullable', 'array'],
            'slots.*' => ['nullable', 'string'],
            'tab' => ['nullable', 'in:slots,html,css,js,source,settings'],
        ];

        if ($page->kind === 'custom') {
            $rules['slug'] = ['required', 'string', 'max:50', 'regex:'.PageStoreRequest::SLUG_PATTERN, 'unique:pages,key,'.$page->id];
            $rules['is_published'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /** 문구는 유형별 최대 글자 수를 넘지 않게 */
    public function after(): array
    {
        return [function (Validator $validator): void {
            /** @var Page $page */
            $page = $this->route('page');
            $input = (array) $this->input('slots', []);

            foreach ($page->slots as $slot) {
                $value = $input[$slot->id] ?? null;
                $max = SlotScanner::TYPES[$slot->type][1] ?? 500;

                if (is_string($value) && mb_strlen($value) > $max) {
                    $validator->errors()->add('slots.'.$slot->id, "{$slot->key} 은(는) {$max}자 이내로 입력해 주세요.");
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => '이름',
            'slug' => '주소',
            'html' => 'HTML',
            'css' => 'CSS',
            'js' => 'JS',
            'seo_title' => 'SEO 제목',
            'seo_description' => 'SEO 설명',
        ];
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
