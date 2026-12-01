<?php

namespace App\Http\Requests\Admin;

use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** AI 연동(API 키·모델) 저장. api_key 를 비우면 저장된 키를 그대로 둠 */
class ChatbotAiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'api_key' => ['nullable', 'string', 'max:255', 'regex:/^[\x21-\x7e]+$/'],
            'model' => ['required', Rule::in(ChatbotSettings::MODELS)],
        ];
    }

    public function attributes(): array
    {
        return ['api_key' => 'API 키', 'model' => '모델'];
    }

    public function messages(): array
    {
        return ['api_key.regex' => 'API 키 형식이 올바르지 않습니다.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['api_key' => trim((string) $this->input('api_key'))]);
    }
}
