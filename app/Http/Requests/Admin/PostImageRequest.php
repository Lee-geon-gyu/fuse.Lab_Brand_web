<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** 본문 에디터의 이미지 업로드 */
class PostImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240']];
    }

    public function messages(): array
    {
        return [
            'image.required' => '이미지 파일을 선택해 주세요.',
            'image.image' => '이미지 파일만 올릴 수 있습니다.',
            'image.mimes' => 'jpg·png·webp·gif 만 올릴 수 있습니다.',
            'image.max' => '이미지는 10MB 이하여야 합니다.',
        ];
    }
}
