{{-- 관리자 화면 머리 (Figma Admin/PageHeader). 오른쪽 버튼 등은 기본 슬롯($slot)에 넣음 --}}
@props(['crumb', 'title', 'tagline' => null, 'description' => null])
<header {{ $attributes->class('flex flex-wrap items-end justify-between gap-6 border-b border-line pb-7') }}>
    <div class="flex min-w-0 flex-col gap-3.5">
        <p class="font-mono text-xs tracking-[1px] text-muted">{{ $crumb }}</p>
        <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
            <h1 class="font-display text-4xl font-semibold tracking-[-1.5px] text-white lg:text-[56px] lg:leading-[normal]">{{ $title }}</h1>
            @if ($tagline)
                <p class="font-serif text-xl text-sub italic lg:text-2xl">{{ $tagline }}</p>
            @endif
        </div>
        @if ($description)
            <p class="text-sm text-sub">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex items-center gap-3">{{ $slot }}</div>
    @endif
</header>
