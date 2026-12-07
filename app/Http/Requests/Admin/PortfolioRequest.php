<?php

namespace App\Http\Requests\Admin;

use App\Enums\BoardType;
use App\Enums\PortfolioCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 포트폴리오 등록·수정 */
class PortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'remove_thumbnail' => $this->boolean('remove_thumbnail'),
            'remove_hero' => $this->boolean('remove_hero'),
            'remove_detail' => $this->boolean('remove_detail'),
        ]);
    }

    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'];

        return [
            'title' => ['required', 'string', 'max:255'],
            'project_name' => ['nullable', 'string', 'max:255'],
            'is_published' => ['boolean'],
            'board' => ['required', Rule::exists('boards', 'key')->where('type', BoardType::Portfolio->value)],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => [Rule::enum(PortfolioCategory::class)],
            'client' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'period' => ['nullable', 'string', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'overview' => ['required', 'string', 'max:1000'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'lead' => ['nullable', 'string', 'max:500'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'screen_caption' => ['nullable', 'string', 'max:255'],
            'thumbnail' => $image,
            'hero' => $image,
            'detail' => $image,
            'remove_thumbnail' => ['boolean'],
            'remove_hero' => ['boolean'],
            'remove_detail' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        $image = fn (string $label) => [
            "{$label}.image" => '이미지 파일만 올릴 수 있습니다. (jpg·png·webp·gif)',
            "{$label}.mimes" => 'jpg·png·webp·gif 파일만 올릴 수 있습니다.',
            "{$label}.max" => '이미지는 10MB 이하여야 합니다.',
        ];

        return [
            'title.required' => '제목을 입력해 주세요.',
            'title.max' => '제목은 255자 이하로 입력해 주세요.',
            'board.*' => '게시판을 선택해 주세요.',
            'categories.required' => '분류를 하나 이상 선택해 주세요.',
            'categories.min' => '분류를 하나 이상 선택해 주세요.',
            'categories.*' => '올바르지 않은 분류입니다.',
            'site_url.url' => '사이트 주소를 https:// 로 시작하는 주소로 입력해 주세요.',
            'overview.required' => '소개를 입력해 주세요.',
            'overview.max' => '소개는 1000자 이하로 입력해 주세요.',
            ...$image('thumbnail'),
            ...$image('hero'),
            ...$image('detail'),
        ];
    }
}
