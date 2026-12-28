{{-- 포트폴리오 목록 (Figma 포폴 서브 — v2 333:10358, 호버 333:9300). 문구는 관리자 서브페이지의 portfolio.* 문구 --}}
@extends('layouts.site')

@section('title', slot_value('portfolio.meta.title', 'Portfolio'))
@section('description', slot_value('portfolio.meta.description', '브랜드와 서비스의 목적에 맞춰 설계하고 실제로 작동하도록 구현한 fuse.lab 포트폴리오'))
@section('body-class', 'pf-page')

@push('head')
    @include('site.portfolio._motion-gate')
@endpush

@section('content')
    <div x-data="portfolioStage">
    {{-- hero --}}
    <section data-pf-hero class="relative flex min-h-[640px] flex-col justify-between overflow-hidden px-5 pt-[140px] pb-10 lg:h-[1000px] lg:min-h-0 lg:px-15 lg:pt-[300px] lg:pb-[88px]">
        <div data-pf-hero-field class="pointer-events-none absolute inset-0" aria-hidden="true">
            <img src="{{ asset('images/portfolio/dot-field.svg') }}" alt=""
                class="absolute -top-[10vw] -left-[19vw] w-[104vw] max-w-none -rotate-6 select-none">
        </div>

        <h1 data-pf-hero-title class="relative font-display text-[min(9.375vw,180px)] leading-none font-bold tracking-[-0.04em]">
            <span data-pf-rise class="flex items-center gap-[0.2em] whitespace-nowrap">
                <span data-pf-word>{{ slot('portfolio.hero.title1', 'Selected') }}</span>
                <span data-pf-pill class="relative block h-[0.889em] w-[1.667em] shrink-0 overflow-hidden rounded-full bg-surface-2">
                    <img src="{{ asset('images/portfolio/hero-inline.webp') }}" alt="" width="600" height="320" class="absolute inset-0 size-full object-cover">
                </span>
                <span data-pf-word>{{ slot('portfolio.hero.title2', 'works') }}</span>
            </span>
            <span data-pf-rise class="flex items-baseline gap-[0.2em] whitespace-nowrap text-white/[0.22]">
                <span data-pf-word>{{ slot('portfolio.hero.title3', 'that') }}</span>
                <span data-pf-word class="font-serif font-normal tracking-[-0.02em] italic">{{ slot('portfolio.hero.title4', 'actually') }}</span>
                <span data-pf-word>{{ slot('portfolio.hero.title5', 'ship') }}<span data-pf-dot class="text-[#5b18f1]">.</span></span>
            </span>
        </h1>

        <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between" data-pf-hero-foot>
            <p class="max-w-[292px] text-sm leading-[1.5] text-white/70 lg:text-[13px]">{{ slot('portfolio.hero.description', '브랜드와 서비스의 목적에 맞춰 설계하고
실제로 작동하도록 구현한 프로젝트들입니다.', 'multiline') }}</p>

            <nav class="flex flex-wrap items-center gap-x-6 gap-y-3 lg:gap-x-7" aria-label="분류 필터">
                @php($filterClass = 'inline-flex items-center gap-2.5 rounded-full border py-2.5 font-mono text-sm leading-[18px] font-medium tracking-[0.14em] transition')
                <a href="{{ route('portfolio.index') }}#works" @class([$filterClass, 'border-white/30 pr-[18px] pl-4 text-white' => ! $category, 'border-transparent text-white/45 hover:text-white' => $category])
                    @if (! $category) aria-current="page" @endif>
                    @unless ($category)
                        <img src="{{ asset('images/portfolio/filter-dot.svg') }}" alt="" width="8" height="8" class="size-2">
                    @endunless
                    ALL
                </a>
                @foreach ($filters as $filter)
                    @php($active = $category === $filter)
                    <a href="{{ route('portfolio.index', ['category' => $filter->value]) }}#works" @class([$filterClass, 'border-white/30 pr-[18px] pl-4 text-white' => $active, 'border-transparent text-white/45 hover:text-white' => ! $active])
                        @if ($active) aria-current="page" @endif>
                        @if ($active)
                            <img src="{{ asset('images/portfolio/filter-dot.svg') }}" alt="" width="8" height="8" class="size-2">
                        @endif
                        {{ $filter->value }}
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    {{-- marquee --}}
    @php($words = array_values(array_filter(array_map('trim', explode(',', slot_value('portfolio.marquee.words', 'WEB, BRANDING, UI/UX, FRONTEND, MVP'))))))
    @if ($words)
        @php($copies = max(4, (int) ceil(8 / count($words))))
        {{-- Swiper 마퀴: 같은 줄(슬라이드)을 이어 붙여 loop + autoplay(delay 0)로 일정한 속도로 흐름 (portfolio.js portfolioMarquee) --}}
        <section class="pf-marquee swiper overflow-hidden border-y border-white/12" x-data="portfolioMarquee" aria-hidden="true">
            <div class="swiper-wrapper py-12 font-display lg:py-16 text-[clamp(40px,4.583vw,88px)] leading-none font-bold tracking-[-0.03em] whitespace-nowrap">
                @foreach (range(1, $copies) as $copy)
                    <div class="swiper-slide flex items-center gap-[0.455em] pr-[0.455em]">
                        @foreach ($words as $i => $word)
                            <span @class(['pf-outline-solid' => $i % 2 === 1])>{{ $word }}</span>
                            <span @class(['pf-diamond text-[0.643em]', 'pf-diamond--core' => $i % 2 === 1])></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 더보기 그리드 --}}
    <section id="works" class="scroll-mt-20 px-5 pt-16 pb-10 lg:px-15 lg:pt-30" data-pf-list
        x-data="portfolioList(@js(['url' => route('portfolio.index', array_filter(['category' => $category?->value])), 'page' => $currentPage, 'hasMore' => $hasMore, 'shown' => $items->count()]))">
        <div class="mb-12 flex items-end justify-between gap-6 lg:mb-20">
            <div class="flex min-w-0 flex-col gap-2">
                <h2 data-pf-list-title class="font-display text-[clamp(48px,6.25vw,120px)] leading-none font-bold tracking-[-0.04em]">{{ slot('portfolio.list.title', 'More works') }}</h2>
                <p data-pf-list-sub class="font-serif text-[clamp(20px,2.292vw,44px)] leading-[normal] text-white/90 italic">{{ slot('portfolio.list.subtitle', 'Built, shipped, and still running.') }}</p>
            </div>
            <p class="shrink-0 font-mono text-[11px] tracking-[0.14em] text-white/50" x-text="String(shown ? 1 : 0).padStart(2, '0') + ' — ' + String(shown).padStart(2, '0')">{{ $items->isEmpty() ? '00 — 00' : '01 — '.str_pad($items->count(), 2, '0', STR_PAD_LEFT) }}</p>
        </div>

        <div x-ref="grid" data-pf-grid class="grid grid-cols-1 gap-x-[30px] sm:grid-cols-2 lg:grid-cols-3" aria-live="polite">
            @include('site.portfolio._items', ['items' => $items, 'start' => 0])
        </div>

        @if ($items->isEmpty())
            <p class="py-24 text-center text-white/60">{{ slot('portfolio.list.empty', '등록된 포트폴리오가 없습니다.') }}</p>
        @endif

        <div class="flex flex-col items-center gap-3 pt-6 lg:pt-[120px]" x-show="hasMore" x-cloak>
            <button type="button" @click="more()" :disabled="loading"
                class="flex h-[59px] w-[178px] items-center justify-center rounded-tl-[18px] rounded-br-[18px] border border-white font-mono text-lg font-medium text-white transition hover:bg-white hover:text-black disabled:opacity-50">
                <span x-show="!loading">{{ slot('portfolio.list.more', 'Load more +') }}</span>
                <span x-show="loading" x-cloak>Loading…</span>
            </button>
            <p x-show="failed" x-cloak class="text-sm text-danger" role="alert">{{ slot('portfolio.list.error', '불러오지 못했습니다. 잠시 뒤 다시 시도해 주세요.') }}</p>
        </div>
    </section>

    @include('site.portfolio._cta', [
        'lead' => slot('portfolio.cta.lead', 'Your project'),
        'trail' => slot('portfolio.cta.trail', 'could be'),
        'italic' => slot('portfolio.cta.italic', 'next'),
        'button' => slot('portfolio.cta.button', '프로젝트 문의하기'),
    ])
    </div>
@endsection
