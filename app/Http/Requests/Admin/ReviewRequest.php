<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Models\Review;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** 확인 요청 생성·수정 (종류는 생성 때만 정함) */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** 이 요청이 다루는 확인 종류 */
    public function kind(): ReviewKind
    {
        /** @var Review|null $review */
        $review = $this->route('review');

        return $review?->kind ?? ReviewKind::from($this->input('kind'));
    }

    public function rules(): array
    {
        $rules = [
            'step_no' => ['required', Rule::enum(ProjectStep::class)],
            'title' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:20'],
            'due_on' => ['nullable', 'date'],
            'reopen' => ['nullable', 'boolean'],
            'pages' => ['nullable', 'array', 'max:100'],
            'pages.*.id' => ['nullable', 'integer'],
            'pages.*.title' => ['required', 'string', 'max:255'],
            'pages.*.content' => ['nullable', 'string', 'max:200000'],
            'pages.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'pages.*.remove_image' => ['nullable', 'boolean'],
            'checklist' => ['nullable', 'array', 'max:100'],
            'checklist.*.id' => ['nullable', 'integer'],
            'checklist.*.label' => ['required', 'string', 'max:255'],
        ];

        if ($this->isMethod('post')) {
            $rules['kind'] = ['required', Rule::enum(ReviewKind::class)];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->kind() !== ReviewKind::Design) {
                    return;
                }

                // 새 화면 행에는 이미지가 필요 (기존 행은 이미 이미지가 있음)
                foreach ((array) $this->input('pages', []) as $i => $row) {
                    $isNew = empty($row['id']);
                    if ($isNew && ! ($this->file("pages.$i.image") instanceof UploadedFile)) {
                        $validator->errors()->add("pages.$i.image", '새 화면에는 이미지를 올려 주세요.');
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'step_no' => '단계',
            'kind' => '종류',
            'title' => '제목',
            'version' => '버전',
            'due_on' => '기한',
            'pages.*.title' => '장·화면 제목',
            'pages.*.content' => '내용',
            'pages.*.image' => '화면 이미지',
            'checklist.*.label' => '체크 항목',
        ];
    }
}
