{{--
    챗봇 위젯 (Figma 챗봇 설정 > Preview > Widget). 사용자 사이트(site.partials.chatbot)와 관리자 Preview 가 함께 씀
    - $settings: ChatbotSettings::present() 결과 (name, greeting, iconLabel, iconUrl, color, on, fg, welcome)
    - $preview: true 면 관리자 화면(부모 x-data = chatbotSettings)의 값을 실시간으로 보여주는 고정 모양
    스타일은 resources/css/site/chatbot.css (.cb-*)
--}}
@props(['settings', 'preview' => false])
<div
    @class(['cb', 'cb--preview' => $preview])
    style="--cb-color: {{ $settings['color'] }}; --cb-on: {{ $settings['on'] }}; --cb-fg: {{ $settings['fg'] }};"
    @if ($preview)
        :style="themeVars"
    @else
        x-data="chatbotWidget"
        data-open-url="{{ route('chatbot.open') }}"
        data-message-url="{{ route('chatbot.messages') }}"
        @keydown.escape.window="open = false"
    @endif
>
    <section
        class="cb-panel"
        aria-label="{{ $settings['name'] }} 챗봇"
        @unless ($preview)
            role="dialog"
            id="chatbot-panel"
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
        @endunless
    >
        <header class="cb-head">
            <span class="cb-avatar cb-avatar--sm"><x-chatbot.avatar :settings="$settings" :preview="$preview" /></span>
            <div class="cb-head__text">
                <p class="cb-head__name" @if ($preview) x-text="form.name" @endif>{{ $settings['name'] }}</p>
                <p class="cb-head__guide" @if ($preview) x-text="form.greeting" @endif>{{ $settings['greeting'] }}</p>
            </div>
            @unless ($preview)
                <button type="button" class="cb-close" @click="open = false" aria-label="챗봇 닫기">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
            @endunless
        </header>

        <div class="cb-body" @unless ($preview) x-ref="log" aria-live="polite" @endunless>
            <div class="cb-row">
                <p class="cb-msg cb-msg--bot" @if ($preview) x-text="form.welcome" @endif>{{ $settings['welcome'] }}</p>
            </div>

            @if ($preview)
                <div class="cb-row cb-row--user">
                    <p class="cb-msg cb-msg--user">브랜드 웹사이트 제작 기간이 얼마나 걸려요?</p>
                </div>
                <div class="cb-row">
                    <p class="cb-msg cb-msg--bot">보통 기획부터 오픈까지 8~12주 정도 걸려요. 페이지 수와 기능에 따라 달라서, 견적문의를 남겨주시면 일정을 같이 알려드릴게요 😄</p>
                </div>
            @else
                <template x-for="(m, i) in messages" :key="i">
                    <div class="cb-row" :class="m.role === 'user' && 'cb-row--user'">
                        <div class="cb-stack">
                            <p class="cb-msg" :class="m.role === 'user' ? 'cb-msg--user' : 'cb-msg--bot'" x-text="m.text"></p>
                            <div class="cb-links" x-show="m.links?.length">
                                <template x-for="link in m.links ?? []" :key="link.href">
                                    <a class="cb-link" :href="link.href" x-text="link.label" @click="followLink(link.href)"></a>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
                <div class="cb-row" x-show="sending" x-cloak>
                    <p class="cb-msg cb-msg--bot cb-msg--typing" x-ref="typing" aria-label="답변 작성 중"><i></i><i></i><i></i></p>
                </div>
            @endif

            <div class="cb-chips">
                @foreach (['견적 문의', '포트폴리오', '진행 과정'] as $chip)
                    @if ($preview)
                        <span class="cb-chip">{{ $chip }}</span>
                    @else
                        <button type="button" class="cb-chip" @click="ask(@js($chip))" :disabled="sending">{{ $chip }}</button>
                    @endif
                @endforeach
            </div>
        </div>

        @if ($preview)
            <div class="cb-form">
                <span class="cb-form__input cb-form__input--placeholder">메시지를 입력하세요</span>
                <span class="cb-send"><x-chatbot.send-icon /></span>
            </div>
        @else
            <form class="cb-form" @submit.prevent="submit">
                <input type="text" class="cb-form__input" x-model="input" x-ref="input" maxlength="200" placeholder="메시지를 입력하세요" aria-label="메시지" autocomplete="off">
                <button type="submit" class="cb-send" :disabled="sending || !input.trim()" aria-label="보내기"><x-chatbot.send-icon /></button>
            </form>
        @endif
    </section>

    @if ($preview)
        <span class="cb-launcher"><span class="cb-avatar"><x-chatbot.avatar :settings="$settings" :preview="true" /></span></span>
    @else
        <button type="button" class="cb-launcher" @click="toggle" :aria-expanded="open" aria-controls="chatbot-panel" aria-label="{{ $settings['name'] }} 챗봇 열기">
            <span class="cb-avatar"><x-chatbot.avatar :settings="$settings" /></span>
        </button>
    @endif
</div>
