{{-- 포트폴리오 타일. $items, $start(앞선 항목 수). 첫 화면과 더보기 조각이 함께 씀. 호버 값은 Figma 333:9300 --}}
@foreach ($items as $item)
    @php
        $thumb = $item->imageUrl('thumbnail');
        $name = $item->client ?: $item->title;
        $tags = collect(explode(',', (string) $item->type))->map(fn ($t) => mb_strtoupper(trim($t)))->filter()->implode(' • ');
    @endphp
    <a href="{{ route('portfolio.show', $item) }}" class="pf-tile group flex min-w-0 flex-col gap-4 lg:gap-5" aria-label="{{ $item->title }} 상세 보기" data-pf-tile>
        <span class="pf-tile-thumb relative block aspect-square overflow-hidden rounded-[20px] bg-surface-2">
            @if ($thumb)
                <img src="{{ $thumb }}" alt="{{ $item->title }}" loading="lazy" decoding="async"
                    class="absolute inset-0 size-full object-cover">
            @endif
            <span class="pf-tile-chip absolute top-4 left-4 z-10 rounded-full bg-[#09090c]/70 px-3.5 py-2 font-mono text-xs leading-[normal] font-medium tracking-[0.14em] text-white lg:top-5 lg:left-5">{{ str_pad($start + $loop->index + 1, 2, '0', STR_PAD_LEFT) }}</span>
            @if ($item->headline)
                <span class="pf-tile-headline absolute inset-x-5 bottom-6 z-10 block font-kr text-[clamp(18px,1.458vw,28px)] leading-[1.25] font-bold tracking-[-0.04em] whitespace-pre-line text-white lg:inset-x-10 lg:bottom-[60px]">{{ trim($item->headline) }}</span>
            @endif
        </span>
        <span class="flex items-center gap-3 lg:gap-5">
            <span class="min-w-0 shrink truncate font-kr text-xl leading-[normal] font-medium tracking-[-0.02em] text-white lg:text-[28px] lg:leading-[34px]" title="{{ $name }}">{{ $name }}</span>
            <span class="h-px min-w-0 flex-1" aria-hidden="true"></span>
            @if ($tags)
                <span class="pf-tags min-w-0 max-w-[48%] truncate font-mono text-[11px] leading-[normal] tracking-[0.14em] text-white/40" title="{{ $tags }}">{{ $tags }}</span>
            @endif
            <img src="{{ asset('images/portfolio/tile-arrow.svg') }}" alt="" width="24" height="24" class="size-6 shrink-0">
        </span>
    </a>
@endforeach
