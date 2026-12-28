{{-- 관리자 챗봇 설정 (Figma 333:17965) --}}
@extends('layouts.admin')

@section('title', '챗봇 설정')

@php
    // Alpine 상태: 업로드 아이콘이면 icon = 'custom' + customUrl
    $state = fn (array $v) => [
        'name' => $v['name'],
        'greeting' => $v['greeting'],
        'icon' => $v['iconUrl'] !== '' ? 'custom' : $v['icon'],
        'customUrl' => $v['iconUrl'],
        'color' => $v['color'],
        'tone' => $v['tone'],
        'welcome' => $v['welcome'],
    ];
    $initial = $state($form);
    // 검증 실패로 돌아왔으면 입력했던 값을 되살림
    foreach (['name', 'greeting', 'icon', 'tone', 'welcome'] as $key) {
        $initial[$key] = old($key, $initial[$key]);
    }
    $initial['color'] = strtolower(old('color', $initial['color']));
    $isConnected = $maskedKey !== null;

    $label = 'text-sm font-medium text-white';
    $field = 'h-[52px] w-full border-b border-white/30 bg-transparent text-base tracking-[-0.32px] text-white outline-none placeholder:text-white/40 focus:border-accent';
    $outline = 'inline-flex items-center justify-center rounded-[10px] border border-white/60 px-7 py-4 text-base font-medium tracking-[-0.32px] whitespace-nowrap text-white hover:bg-white/10';
    $primary = 'inline-flex items-center justify-center rounded-[10px] bg-accent px-7 py-4 text-base font-medium tracking-[-0.32px] whitespace-nowrap text-white hover:brightness-110';
@endphp

@section('content')
    <x-admin.page-header crumb="ADMIN / 06" title="Chatbot" tagline="Your studio, on call." description="사용자 페이지 오른쪽 아래 챗봇 위젯 · 저장하면 바로 반영됩니다" />

    <div
        class="mt-10 grid gap-12 lg:grid-cols-[minmax(0,1fr)_480px] lg:gap-16"
        x-data="chatbotSettings({ form: @js($initial), saved: @js($state($saved)) })"
    >
        <div class="flex min-w-0 flex-col gap-8">
            @if ($hasDraft)
                <p class="border border-line bg-surface-2 px-4 py-3 text-sm text-sub">임시저장한 내용을 불러왔어요. 사용자 위젯에는 <strong class="font-medium text-white">저장</strong>해야 반영됩니다.</p>
            @endif

            <form id="chatbot-form" method="post" action="{{ route('admin.chatbot.update') }}" enctype="multipart/form-data" class="flex flex-col gap-8" novalidate data-guard @if ($errors->hasAny(['name', 'greeting', 'icon', 'icon_file', 'color', 'tone', 'welcome'])) data-dirty @endif>
                @csrf
                @method('PUT')
                {{-- 입력창에서 Enter 를 누르면 임시저장이 아니라 저장이 되도록 --}}
                <button type="submit" name="intent" value="save" class="sr-only" tabindex="-1" aria-hidden="true">저장</button>

                <div class="grid gap-6 sm:grid-cols-2">
                    <label class="flex min-w-0 flex-col gap-2">
                        <span class="flex gap-1 text-[15px] font-medium tracking-[-0.3px]">AI 이름 <span class="text-danger">*</span></span>
                        <input type="text" name="name" x-model="form.name" maxlength="50" required placeholder="fuse bot" class="{{ $field }}">
                        @error('name') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="flex min-w-0 flex-col gap-2">
                        <span class="flex gap-1 text-[15px] font-medium tracking-[-0.3px]">안내문구 <span class="text-danger">*</span></span>
                        <input type="text" name="greeting" x-model="form.greeting" maxlength="200" required placeholder="무엇이든 물어보세요" class="{{ $field }}">
                        @error('greeting') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                    </label>
                </div>

                <div class="flex flex-wrap gap-x-12 gap-y-8">
                    <div class="flex flex-col gap-3">
                        <p class="{{ $label }}">아이콘</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="hidden" name="icon" :value="form.icon">
                            @foreach (\App\Services\Chatbot\ChatbotSettings::ICON_PRESETS as $preset)
                                <button type="button" class="cbadmin-icon" :aria-pressed="form.icon === @js($preset)" @click="form.icon = @js($preset)" data-touch aria-label="아이콘 {{ $preset }}"><x-chatbot.glyph :icon="$preset" /></button>
                            @endforeach
                            <template x-if="form.customUrl">
                                <button type="button" class="cbadmin-icon" :aria-pressed="form.icon === 'custom'" @click="form.icon = 'custom'" data-touch aria-label="업로드한 아이콘">
                                    <img :src="form.customUrl" alt="" class="size-full object-cover">
                                </button>
                            </template>
                            <input type="file" name="icon_file" accept="image/png,image/jpeg,image/webp,image/gif" class="sr-only" tabindex="-1" x-ref="file" @change="pickFile($event)">
                            <button type="button" class="{{ $outline }}" @click="$refs.file.click()">파일 선택</button>
                        </div>
                        <p class="max-w-[360px] truncate text-xs text-muted" x-show="fileName" x-text="fileName" :title="fileName" x-cloak></p>
                        @error('icon') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
                        @error('icon_file') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-3">
                        <p class="{{ $label }}">테마 색상</p>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @foreach (\App\Services\Chatbot\ChatbotSettings::COLOR_PRESETS as $preset)
                                <button type="button" class="cbadmin-swatch" style="background: {{ $preset }}" :aria-pressed="form.color === '{{ $preset }}'" @click="setColor('{{ $preset }}')" data-touch aria-label="테마 색상 {{ $preset }}"></button>
                            @endforeach
                            <label class="flex gap-2 border-b border-line-strong py-2 font-mono text-sm focus-within:border-accent">
                                <span class="text-muted">#</span>
                                <input type="text" x-model="hex" maxlength="6" spellcheck="false" autocomplete="off" aria-label="테마 색상 HEX" class="w-[51px] bg-transparent text-white uppercase outline-none">
                                <input type="hidden" name="color" :value="'#' + hex">
                            </label>
                        </div>
                        <p class="text-[13px] text-danger" x-show="!validHex" x-cloak>#8B5CFF 처럼 6자리 HEX 를 입력해 주세요.</p>
                        @error('color') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset class="flex min-w-0 flex-col gap-3">
                    <legend class="{{ $label }} mb-3">말투 설정</legend>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach (\App\Services\Chatbot\ChatbotSettings::TONES as $value => $tone)
                            <label class="cbadmin-tone">
                                <input type="radio" name="tone" value="{{ $value }}" x-model="form.tone" class="sr-only" @checked($initial['tone'] === $value)>
                                <span class="flex items-center justify-between gap-3 text-[15px] font-medium text-white">
                                    {{ $tone['label'] }}
                                    <span class="cbadmin-radio" aria-hidden="true"></span>
                                </span>
                                <span class="text-xs text-muted">{{ $tone['hint'] }}</span>
                                <span class="cbadmin-tone__sample text-[13px]">{{ $tone['sample'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('tone') <p class="text-[13px] text-danger">{{ $message }}</p> @enderror
                </fieldset>

                <label class="flex flex-col gap-2.5">
                    <span class="{{ $label }}">환영 메세지</span>
                    <textarea name="welcome" x-model="form.welcome" rows="3" maxlength="500" required class="min-h-[104px] w-full resize-y rounded-lg border border-line-strong bg-transparent px-5 py-4 text-[15px] leading-[26px] text-white outline-none focus:border-accent"></textarea>
                    @error('welcome') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                </label>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line pt-5">
                    <button type="submit" form="chatbot-reset" class="text-sm text-danger hover:underline" @click="if (! confirm('저장한 설정과 임시저장을 지우고 기본값으로 되돌릴까요?')) $event.preventDefault()">기본값으로 초기화</button>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" class="text-sm text-sub hover:text-white" @click="cancel">취소</button>
                        <button type="submit" name="intent" value="draft" class="{{ $outline }}">임시저장</button>
                        <button type="submit" name="intent" value="save" class="{{ $primary }}">저장</button>
                    </div>
                </div>
            </form>

            {{-- AI 연동 --}}
            <section class="flex flex-col gap-6 rounded-xl border border-line bg-surface px-5 py-7 sm:px-8" aria-labelledby="chatbot-ai-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-baseline gap-2.5">
                        <h2 id="chatbot-ai-title" class="text-[22px] font-medium text-white">AI 연동</h2>
                        <p class="font-serif text-base text-muted italic">Claude API</p>
                    </div>
                    <p class="flex items-center gap-2 text-[13px] text-sub">
                        <span class="size-1.5 rounded-full {{ $isConnected ? 'bg-[#22c55e]' : 'bg-muted' }}"></span>
                        @if ($isConnected)
                            연결됨 · 이번 달 {{ number_format($monthlyCount) }}회 응답
                        @else
                            연결 안 됨 · 규칙 기반 응답 중
                        @endif
                    </p>
                </div>

                <form id="chatbot-ai-form" method="post" action="{{ route('admin.chatbot.ai.update') }}" class="flex flex-wrap items-end gap-6" autocomplete="off" data-guard @if ($errors->hasAny(['api_key', 'model'])) data-dirty @endif>
                    @csrf
                    @method('PUT')
                    <label class="flex min-w-[240px] flex-1 flex-col gap-2">
                        <span class="text-[15px] font-medium tracking-[-0.3px]">API 키</span>
                        <input type="password" name="api_key" autocomplete="new-password" spellcheck="false" placeholder="{{ $maskedKey ?? 'sk-ant-...' }}" class="{{ $field }}">
                        <span class="text-[13px] tracking-[-0.26px] text-white/45">{{ $isConnected ? '저장된 키는 다시 표시되지 않습니다 · 새 키를 입력하면 교체됩니다' : '키를 저장하면 암호화해 보관하며 다시 표시되지 않습니다' }}</span>
                        @error('api_key') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                    </label>
                    <div class="flex flex-col gap-2.5 pb-[30px]">
                        <span class="{{ $label }}">모델</span>
                        <x-admin.select name="model" class="min-w-[172px]">
                            @foreach (\App\Services\Chatbot\ChatbotSettings::MODELS as $model)
                                <option value="{{ $model }}" @selected(old('model', $ai['model']) === $model) class="bg-black">{{ $model }}</option>
                            @endforeach
                        </x-admin.select>
                        @error('model') <span class="text-[13px] text-danger">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex items-center gap-4 pb-6">
                        @if ($isConnected)
                            <button type="submit" form="chatbot-ai-delete" class="text-[13px] text-danger hover:underline" @click="if (! confirm('저장된 API 키를 삭제할까요? 이후에는 규칙 기반 응답으로 답합니다.')) $event.preventDefault()">키 삭제</button>
                        @endif
                        <button type="submit" class="{{ $primary }}">저장</button>
                    </div>
                </form>

                <p class="text-xs text-muted">AI 응답이 실패하면 위젯이 규칙 기반 답변으로 대신 응답합니다 · 세션당 시간 30회 제한</p>
            </section>
        </div>

        {{-- Preview: 사용자 위젯과 같은 컴포넌트 --}}
        <aside class="flex min-w-0 flex-col gap-5 lg:border-l lg:border-line lg:pl-10" aria-label="미리보기">
            <div class="flex items-baseline gap-2.5 whitespace-nowrap">
                <h2 class="font-display text-[28px] font-semibold text-white">Preview</h2>
                <p class="font-serif text-base text-muted italic">Live widget.</p>
            </div>
            <x-chatbot.widget :settings="$form" :preview="true" />
        </aside>
    </div>

    <form id="chatbot-reset" method="post" action="{{ route('admin.chatbot.reset') }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
    <form id="chatbot-ai-delete" method="post" action="{{ route('admin.chatbot.ai.destroy') }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
@endsection
