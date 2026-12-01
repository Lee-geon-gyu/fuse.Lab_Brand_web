<?php

namespace App\Http\Requests\Admin;

use App\Enums\BoardType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** 게시글 작성·수정 */
class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'visible' => $this->boolean('visible'),
            'is_pinned' => $this->boolean('is_pinned'),
            'remove_cover' => $this->boolean('remove_cover'),
        ]);
    }

    public function rules(): array
    {
        return [
            'board_id' => ['required', Rule::exists('boards', 'id')->where('type', BoardType::List->value)],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'portfolio_id' => ['nullable', Rule::exists('portfolios', 'id')->whereNull('deleted_at')],
            'body' => ['nullable', 'string', 'max:200000'],
            'visible' => ['boolean'],
            'intent' => ['nullable', Rule::in(['draft', 'save'])],
            'published_at' => ['nullable', 'date'],
            'is_pinned' => ['boolean'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'remove_cover' => ['boolean'],
            'attachments' => ['nullable', 'array', 'max:20'],
            'attachments.*' => ['file', 'max:20480'],
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'board_id.*' => '글을 쓸 수 있는 게시판을 선택해 주세요.',
            'title.required' => '제목을 입력해 주세요.',
            'title.max' => '제목은 255자 이하로 입력해 주세요.',
            'subtitle.max' => '상단 문구는 255자 이하로 입력해 주세요.',
            'portfolio_id.exists' => '연결할 포트폴리오를 다시 선택해 주세요.',
            'published_at.date' => '게시 일시를 올바르게 입력해 주세요.',
            'cover.image' => '배경 이미지는 이미지 파일이어야 합니다.',
            'cover.mimes' => '배경 이미지는 jpg·png·webp·gif 만 올릴 수 있습니다.',
            'cover.max' => '배경 이미지는 10MB 이하여야 합니다.',
            'attachments.max' => '첨부파일은 20개까지 올릴 수 있습니다.',
            'attachments.*.max' => '첨부파일은 파일당 20MB 이하여야 합니다.',
            'attachments.*.file' => '첨부파일을 올리지 못했습니다.',
        ];
    }

    /** 저장 버튼이면 노출 토글을 따르고, 임시저장 버튼이면 항상 숨김(draft) */
    public function isVisible(): bool
    {
        return $this->input('intent') !== 'draft' && $this->boolean('visible');
    }

    public function publishAt(): ?Carbon
    {
        return $this->filled('published_at') ? Carbon::parse($this->input('published_at')) : null;
    }
}
