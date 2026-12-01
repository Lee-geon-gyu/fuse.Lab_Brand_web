{{--
    진행 단계 (Figma Customer/Phase) — 마이페이지 가로 타임라인의 한 칸
    - state: done · current · upcoming. check 가 비면 컨펌 줄을 숨김
    - url 이 있으면 칸 전체가 그 확인 화면으로 가는 링크 (data-phase-bar 는 GSAP 가 채움 효과를 줌)
--}}
@props(['state' => 'done', 'no' => '01', 'title' => '', 'date' => '', 'check' => '', 'url' => null])
@php
    $bar = match ($state) {
        'current' => 'h-1 bg-accent',
        'upcoming' => 'h-0.5 bg-line',
        default => 'h-0.5 bg-white',
    };
    $noColor = match ($state) {
        'current' => 'text-white',
        'upcoming' => 'text-line-strong',
        default => 'text-muted',
    };
    $titleColor = match ($state) {
        'current' => 'text-white',
        'upcoming' => 'text-muted',
        default => 'text-sub',
    };
    $dateColor = match ($state) {
        'current' => 'text-sub',
        'upcoming' => 'text-line-strong',
        default => 'text-muted',
    };
    $checkColor = match ($state) {
        'current' => 'text-accent',
        'upcoming' => 'text-line-strong',
        default => 'text-muted',
    };
@endphp
<li {{ $attributes->class(['flex min-w-0 flex-col items-start']) }} @if ($state === 'current') aria-current="step" @endif>
    <span class="block w-full {{ $bar }}" data-phase-bar></span>
    <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @endif @class(['flex w-full min-w-0 flex-col items-start gap-2 pt-6 pr-5', 'group focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent' => $url]) data-phase-body>
        <p class="font-display text-[56px] leading-none font-semibold tracking-[-2.24px] {{ $noColor }}">{{ $no }}</p>
        <p @class(['text-[17px] leading-[1.4] font-medium tracking-[-0.34px]', $titleColor, 'transition-colors group-hover:text-white' => $url])>{{ $title }}</p>
        @if ($date !== '')
            <p class="font-mono text-[13px] {{ $dateColor }}">{{ $date }}</p>
        @endif
        @if ($check !== '')
            <p class="text-[13px] tracking-[-0.26px] {{ $checkColor }}">{{ $check }}</p>
        @endif
    </{{ $url ? 'a' : 'div' }}>
</li>
