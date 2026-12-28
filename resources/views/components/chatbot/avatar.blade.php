{{-- 챗봇 아이콘 (픽셀 아이콘 또는 업로드 이미지). $preview 면 관리자 화면의 form 상태를 따라 바뀜 --}}
@props(['settings', 'preview' => false])
@if ($preview)
    <img x-show="iconUrl" :src="iconUrl" alt="" class="size-full object-cover" @if ($settings['iconUrl'] === '') style="display:none" @endif>
    @foreach (\App\Services\Chatbot\ChatbotSettings::ICON_PRESETS as $preset)
        <x-chatbot.glyph :icon="$preset" x-show="iconLabel === {{ Js::from($preset) }}" :style="$settings['iconLabel'] === $preset ? null : 'display:none'" />
    @endforeach
@elseif ($settings['iconUrl'] !== '')
    <img src="{{ $settings['iconUrl'] }}" alt="" class="size-full object-cover">
@else
    <x-chatbot.glyph :icon="$settings['iconLabel']" />
@endif
