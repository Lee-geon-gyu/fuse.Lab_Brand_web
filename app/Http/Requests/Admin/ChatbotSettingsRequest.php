<?php

namespace App\Http\Requests\Admin;

use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 챗봇 외형·말투 저장 (intent: save 저장 / draft 임시저장) */
class ChatbotSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'intent' => ['required', Rule::in(['save', 'draft'])],
            'name' => ['required', 'string', 'max:50'],
            'greeting' => ['required', 'string', 'max:200'],
            'icon' => ['required', Rule::in([...ChatbotSettings::ICON_PRESETS, 'custom'])],
            'icon_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tone' => ['required', Rule::in(array_keys(ChatbotSettings::TONES))],
            'welcome' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'AI 이름',
            'greeting' => '안내문구',
            'icon' => '아이콘',
            'icon_file' => '아이콘 파일',
            'color' => '테마 색상',
            'tone' => '말투',
            'welcome' => '환영 메시지',
        ];
    }

    public function messages(): array
    {
        return ['color.regex' => '테마 색상은 #8b5cff 처럼 입력해 주세요.'];
    }

    protected function prepareForValidation(): void
    {
        $color = trim((string) $this->input('color'));

        $this->merge([
            'color' => $color === '' ? '' : '#'.ltrim($color, '#'),
            'welcome' => str_replace("\r\n", "\n", (string) $this->input('welcome')),
        ]);
    }
}
