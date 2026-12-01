{{--
    진행 트랙 (Figma Customer/Step) — 마커 + 연결선 + STEP 번호·단계명·일자·태그
    - state: done(보라 체크) · current(링 마커) · upcoming(빈 원). line=false 면 마지막 칸처럼 연결선 생략
--}}
@props(['state' => 'done', 'step' => 'STEP 01', 'title' => '', 'date' => '', 'tag' => '', 'line' => true])
@php
    $stepColor = match ($state) {
        'current' => 'text-accent',
        'upcoming' => 'text-white/35',
        default => 'text-white/50',
    };
    $titleColor = match ($state) {
        'current' => 'text-white',
        'upcoming' => 'text-white/40',
        default => 'text-white/75',
    };
    $dateColor = $state === 'upcoming' ? 'text-white/30' : 'text-white/50';
    $tagColor = $state === 'upcoming' ? 'text-accent/50' : 'text-accent';
@endphp
<div {{ $attributes->class(['flex min-w-0 flex-col items-start gap-4']) }} @if ($state === 'current') aria-current="step" @endif>
    <div class="flex w-full items-center">
        @if ($state === 'done')
            <span class="grid size-6 shrink-0 place-items-center rounded-full bg-accent">
                <img src="{{ asset('images/customer/check.svg') }}" alt="" width="14" height="14" class="size-3.5">
            </span>
        @elseif ($state === 'current')
            <span class="relative size-6 shrink-0">
                <img src="{{ asset('images/customer/step-marker.svg') }}" alt="" width="60" height="60"
                    class="pointer-events-none absolute -inset-[75%] max-w-none">
            </span>
        @else
            <span class="size-6 shrink-0 rounded-full border-[1.5px] border-white/30"></span>
        @endif
        @if ($line)
            <span class="h-0.5 min-w-px flex-1 {{ $state === 'done' ? 'bg-accent' : 'bg-white/15' }}"></span>
        @endif
    </div>
    <div class="flex w-full min-w-0 flex-col items-start gap-1.5 pr-5">
        <p class="font-mono text-xs font-medium tracking-[0.48px] {{ $stepColor }}">{{ $step }}</p>
        <p class="text-[17px] leading-[1.4] font-bold tracking-[-0.34px] {{ $titleColor }}">{{ $title }}</p>
        @if ($date !== '')
            <p class="font-mono text-xs {{ $dateColor }}">{{ $date }}</p>
        @endif
        @if ($tag !== '')
            <p class="font-mono text-[11px] font-medium {{ $tagColor }}">{{ $tag }}</p>
        @endif
    </div>
</div>
