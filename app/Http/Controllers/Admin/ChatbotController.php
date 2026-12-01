<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChatbotAiRequest;
use App\Http\Requests\Admin\ChatbotSettingsRequest;
use App\Services\Chatbot\ChatbotSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function __construct(private readonly ChatbotSettings $settings) {}

    public function edit(): View
    {
        $draft = $this->settings->draft();

        return view('admin.chatbot.edit', [
            'saved' => $this->settings->present($this->settings->current()),
            'form' => $this->settings->present($draft ?? $this->settings->current()),
            'hasDraft' => $draft !== null,
            'ai' => $this->settings->ai(),
            'maskedKey' => $this->settings->maskedKey(),
            'monthlyCount' => $this->settings->monthlyCount(),
        ]);
    }

    /** 저장(위젯에 반영) 또는 임시저장(미리보기에만 반영) */
    public function update(ChatbotSettingsRequest $request): RedirectResponse
    {
        $values = $request->safe()->only(['name', 'greeting', 'color', 'tone', 'welcome']);
        $values['icon'] = $this->resolveIcon($request);

        if ($request->validated('intent') === 'draft') {
            $this->settings->saveDraft($values);

            return to_route('admin.chatbot.edit')->with('status', '임시저장했습니다. 사용자 위젯에는 저장해야 반영됩니다.');
        }

        $this->settings->save($values);

        return to_route('admin.chatbot.edit')->with('status', '챗봇 설정을 저장했습니다.');
    }

    public function reset(): RedirectResponse
    {
        $this->settings->reset();

        return to_route('admin.chatbot.edit')->with('status', '챗봇 설정을 기본값으로 되돌렸습니다.');
    }

    public function updateAi(ChatbotAiRequest $request): RedirectResponse
    {
        $this->settings->saveAi($request->validated('api_key') ?: null, $request->validated('model'));

        return to_route('admin.chatbot.edit')->with('status', 'AI 연동 설정을 저장했습니다.');
    }

    public function destroyAi(): RedirectResponse
    {
        $this->settings->deleteApiKey();

        return to_route('admin.chatbot.edit')->with('status', 'API 키를 삭제했습니다. 이제 규칙 기반 응답으로 답합니다.');
    }

    /** 글자 아이콘이면 그 값, 업로드면 새 파일(없으면 지금 쓰는 업로드 파일) 경로 */
    private function resolveIcon(Request $request): string
    {
        $icon = $request->input('icon');
        if ($icon !== 'custom') {
            return $icon;
        }

        if ($file = $request->file('icon_file')) {
            return $file->storePublicly(ChatbotSettings::ICON_DIR, 'public');
        }

        $existing = $this->settings->formState()['icon'];
        if (in_array($existing, ChatbotSettings::ICON_PRESETS, true)) {
            throw ValidationException::withMessages(['icon_file' => '아이콘으로 쓸 파일을 선택해 주세요.']);
        }

        return $existing;
    }
}
