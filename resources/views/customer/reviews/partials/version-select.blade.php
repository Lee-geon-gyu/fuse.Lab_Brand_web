{{-- 버전 선택 (같은 제목의 다른 버전). 현재 버전 · 요청일을 보여주고 누르면 다른 버전으로 이동 --}}
@props(['review', 'versions', 'project'])
<div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="if (menu) { menu = false; $refs.button.focus() }" @focusout="$event.relatedTarget && ! $el.contains($event.relatedTarget) && (menu = false)">
    <button type="button" x-ref="button" @click="menu = !menu" :aria-expanded="menu"
        class="flex items-center gap-2.5 rounded-lg border border-line py-2 pr-3 pl-3.5 transition hover:border-line-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
        <span class="font-mono text-[13px] font-medium whitespace-nowrap text-white">{{ $review->version }}</span>
        <span class="font-mono text-[13px] whitespace-nowrap text-muted">{{ $review->created_at?->format('m.d') }}</span>
        <img src="{{ asset('images/reviews/chevron.svg') }}" alt="" width="14" height="14" class="size-3.5">
    </button>
    <ul x-show="menu" x-cloak x-transition.opacity class="absolute top-full right-0 z-30 mt-2 min-w-44 overflow-hidden rounded-lg border border-line bg-surface-2 py-1 shadow-[0px_12px_32px_rgba(0,0,0,0.6)]">
        @foreach ($versions as $version)
            <li>
                <a href="{{ route('customer.reviews.show', [$project, $version]) }}" @class([
                    'flex items-center justify-between gap-6 px-3.5 py-2 font-mono text-[13px] transition hover:bg-white/5',
                    'text-white' => $version->id === $review->id,
                    'text-sub' => $version->id !== $review->id,
                ])>
                    <span>{{ $version->version }}</span>
                    <span class="text-muted">{{ $version->created_at?->format('m.d') }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
