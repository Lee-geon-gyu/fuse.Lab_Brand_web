{{--
    챗봇 아이콘 (글자 또는 업로드 이미지). 사용자 위젯과 관리자 Preview 가 함께 씀
    - $preview: 관리자 Preview 에서는 부모 Alpine 상태(form)를 따라 바뀜
--}}
@props(['settings', 'preview' => false])
@if ($preview)
    <img x-show="iconUrl" :src="iconUrl" alt="" class="size-full object-cover" @if ($settings['iconUrl'] === '') style="display:none" @endif>
    <span x-show="!iconUrl" x-text="iconLabel">{{ $settings['iconLabel'] }}</span>
@elseif ($settings['iconUrl'] !== '')
    <img src="{{ $settings['iconUrl'] }}" alt="" class="size-full object-cover">
@else
    <span>{{ $settings['iconLabel'] }}</span>
@endif
