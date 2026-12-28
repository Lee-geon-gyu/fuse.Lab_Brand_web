{{-- 포트폴리오 상세 (Figma 포폴 서브 상세 — Redesign v2 333:8772). 고정 문구는 portfolio-detail.* 문구 --}}
@extends('layouts.site')

@php
    // 글자 수에 맞춰 큰 워드마크 크기(vw)를 줄인다: 한글은 1em, 그 밖의 글자는 0.64em 폭으로 어림
    $fit = function (string $text, float $max, float $budget = 84): float {
        $em = 0.2;
        foreach (mb_str_split($text) as $char) {
            $em += preg_match('/[\x{AC00}-\x{D7A3}\x{3130}-\x{318F}\x{4E00}-\x{9FFF}]/u', $char) ? 1.0 : ($char === ' ' ? 0.3 : 0.64);
        }

        return round(min($max, $budget / max($em, 1)), 2);
    };
    $period = $portfolio->period ? str_replace([' ~ ', ' – ', ' - '], ' — ', $portfolio->period) : null;
    $categories = collect($portfolio->categories ?? [])->implode(' · ');
    $keywords = collect($portfolio->keywords ?? [])->filter()->values();
    $number = str_pad($position, 2, '0', STR_PAD_LEFT);
    $heroUrl = $portfolio->imageUrl('hero') ?? $portfolio->imageUrl('thumbnail');
    $screenUrl = $portfolio->imageUrl('detail');
    $headlineLines = preg_split('/\R/u', trim((string) $portfolio->headline), 2);
    $paragraphs = preg_split('/\R\s*\R/u', trim((string) $portfolio->overview), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $titleVw = $fit($portfolio->title, 21.875);
    // 한 줄로 맞추면 너무 작아지는 긴 제목은 최소 크기로 두고 줄바꿈
    $wrapTitle = $titleVw < 7;
    $titleVw = max($titleVw, 7);
    $floatSubtitle = ! $wrapTitle && mb_strlen((string) $portfolio->subtitle) <= 24;
    $subtitleBar = rtrim((string) $portfolio->subtitle, '.');
@endphp

@section('title', $portfolio->title.' — '.slot_value('portfolio-detail.meta.title', 'Portfolio'))
@section('description', $description ?: slot_value('portfolio.meta.description', '브랜드와 서비스의 목적에 맞춰 설계하고 실제로 작동하도록 구현한 fuse.lab 포트폴리오'))
@section('body-class', 'pf-page')

@push('head')
    @include('site.portfolio._motion-gate')
@endpush

@section('content')
    <div x-data="portfolioDetailStage">
    {{-- hero --}}
    <section data-pf-detail-hero class="relative flex min-h-[640px] flex-col justify-between overflow-hidden px-5 pt-[120px] lg:h-[1080px] lg:min-h-0 lg:px-15">
        @if ($heroUrl)
            <div data-pf-hero-art class="absolute inset-0 -z-10">
                <img src="{{ $heroUrl }}" alt="" class="absolute inset-0 size-full object-cover">
            </div>
        @endif
        <div class="absolute inset-0 -z-10 bg-black/20"></div>
        {{-- 좁은 화면: 밝은 배경에서도 상단 글자가 읽히게 --}}
        <div class="absolute inset-x-0 top-0 -z-10 h-80 bg-gradient-to-b from-[#09090c]/85 via-[#09090c]/70 via-65% to-[#09090c]/0 lg:hidden"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-[60%] bg-gradient-to-b from-[#09090c]/0 to-[#09090c]"></div>

        <div data-pf-hero-meta class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 py-4 font-mono leading-[normal] text-[11px] font-medium tracking-[0.14em] text-white/85 lg:text-base">
            <a href="{{ $backUrl }}" class="basis-full transition-colors hover:text-white lg:basis-auto">{{ slot('portfolio-detail.hero.back', '← 목록으로') }}</a>
            <p>{{ $number }}@if ($categories) — {{ mb_strtoupper($categories) }}@endif</p>
            @if ($period)
                <p>{{ $period }}</p>
            @endif
            @if ($keywords->isNotEmpty())
                <p class="whitespace-pre">{{ $keywords->take(2)->map(fn ($k) => '#'.$k)->implode('  ') }}</p>
            @elseif ($portfolio->client)
                <p>{{ $portfolio->client }}</p>
            @endif
            <p class="hidden lg:block">{{ slot('portfolio-detail.hero.scroll', 'SCROLL ↓') }}</p>
        </div>

        <div class="relative" style="--pf-title: min({{ $titleVw }}vw, 420px)">
            @if ($portfolio->subtitle)
                <p data-pf-hero-sub @class(['mb-2 text-right font-serif text-[clamp(18px,2.083vw,40px)] text-white italic', 'lg:absolute lg:right-0 lg:mb-0 lg:[top:calc(var(--pf-title)*0.167)]' => $floatSubtitle, 'line-clamp-2' => ! $floatSubtitle])>{{ $portfolio->subtitle }}</p>
            @endif
            <h1 data-pf-hero-title @class(['-mb-[0.024em] -ml-[0.057em] flex items-end font-display text-[length:var(--pf-title)] font-bold tracking-[-0.06em] text-white', 'whitespace-nowrap leading-none' => ! $wrapTitle, 'leading-[1.1] break-keep wrap-anywhere' => $wrapTitle])>
                <span data-pf-word>{{ $portfolio->title }}</span>
                <span class="pf-diamond mb-[0.145em] ml-[0.04em] text-[0.18em]" aria-hidden="true"></span>
            </h1>
        </div>
    </section>

    {{-- statement --}}
    @if (filled($portfolio->headline))
        <section class="px-5 pt-24 pb-20 lg:px-15 lg:pt-[200px] lg:pb-40">
            <p class="font-mono text-[11px] leading-[normal] font-medium tracking-[0.14em] text-white/50">{{ slot('portfolio-detail.overview.label', '01 — OVERVIEW') }}</p>
            <div class="mt-6 lg:mt-12" data-pf-statement>
                @php
                    $inline = $portfolio->imageUrl('thumbnail');
                    $words = preg_split('/\s+/u', trim($headlineLines[0]));
                    // 알약 이미지만 다음 줄로 떨어지지 않게 짧은 마지막 어절과 묶음
                    $tail = $inline && mb_strlen(end($words)) <= 8 ? array_pop($words) : '';
                @endphp
                <p data-pf-line class="font-kr text-[clamp(30px,5.833vw,112px)] leading-[1.25] font-bold tracking-[-0.04em]">
                    <span data-pf-word>{{ implode(' ', $words) }}</span>
                    @if ($inline)
                        <span class="whitespace-nowrap">@if ($tail !== '')<span data-pf-word>{{ $tail }}</span>@endif

                            <span data-pf-pill class="relative ml-[0.09em] inline-block h-[1.25em] w-[2.5em] overflow-hidden rounded-full bg-surface-2 align-top">
                                <img src="{{ $inline }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                            </span>
                        </span>
                    @endif
                </p>
                @if (isset($headlineLines[1]))
                    <p data-pf-line class="font-kr text-[clamp(30px,5.833vw,112px)] leading-[1.25] font-bold tracking-[-0.04em] text-white/[0.22]"><span data-pf-word>{{ rtrim($headlineLines[1], '.') }}<span data-pf-dot class="text-[#5b18f1]">.</span></span></p>
                @endif
            </div>
        </section>
    @endif

    {{-- project info --}}
    <section class="flex flex-col gap-12 px-5 pb-24 lg:flex-row lg:gap-[min(6.25vw,120px)] lg:px-15 lg:pb-[200px]">
        <div data-pf-info-head class="flex w-full shrink-0 flex-col gap-6 lg:w-[min(29.17vw,560px)]">
            <h2 class="font-sans text-[28px] leading-[1.3] font-bold tracking-[-0.02em] lg:text-[40px]">{{ $portfolio->project_name ?: $portfolio->title }}</h2>
            @if ($portfolio->tagline)
                <p class="font-serif text-xl leading-[normal] text-white/60 italic lg:text-[28px]">{{ $portfolio->tagline }}</p>
            @endif
        </div>

        <div class="min-w-0 flex-1">
            @php $row = 'flex flex-col gap-3 border-t border-white/12 py-8 lg:flex-row lg:gap-10'; @endphp
            @php $label = 'flex w-[200px] shrink-0 gap-4 font-mono font-medium whitespace-nowrap'; @endphp
            @php $index = 0; @endphp
            @if ($keywords->isNotEmpty())
                <div data-pf-row class="{{ $row }}">
                    <p class="{{ $label }}"><span class="text-[11px] tracking-[0.14em] text-white/30">{{ chr(65 + $index++) }}</span><span class="text-xs tracking-[0.14em] text-white/70">{{ slot('portfolio-detail.info.keyword', 'KEYWORD') }}</span></p>
                    <ul class="flex min-w-0 flex-1 flex-wrap gap-2">
                        @foreach ($keywords as $keyword)
                            <li class="max-w-full truncate rounded-full border border-white/25 px-[18px] py-2.5 text-sm leading-[17px] text-white/85" title="{{ $keyword }}"># {{ $keyword }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($period)
                <div data-pf-row class="{{ $row }}">
                    <p class="{{ $label }}"><span class="text-[11px] tracking-[0.14em] text-white/30">{{ chr(65 + $index++) }}</span><span class="text-xs tracking-[0.14em] text-white/70">{{ slot('portfolio-detail.info.date', 'DATE') }}</span></p>
                    <p class="min-w-0 flex-1 font-display text-[28px] leading-none font-bold tracking-[-0.03em] lg:text-[40px]">{{ $period }}</p>
                </div>
            @endif

            @if ($paragraphs)
                <div data-pf-row class="{{ $row }}">
                    <p class="{{ $label }}"><span class="text-[11px] tracking-[0.14em] text-white/30">{{ chr(65 + $index++) }}</span><span class="text-xs tracking-[0.14em] text-white/70">{{ slot('portfolio-detail.info.story', 'STORY') }}</span></p>
                    <div class="flex min-w-0 flex-1 flex-col gap-[21px] text-base leading-[1.8] tracking-[-0.02em] text-white/70 lg:text-lg">
                        @foreach ($paragraphs as $paragraph)
                            <p class="whitespace-pre-line">{{ $paragraph }}</p>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- showcase: 화면 캡처 --}}
    @if ($screenUrl || $portfolio->site_url)
        <section data-pf-showcase @class(['relative overflow-hidden px-5 pt-20 pb-32 lg:px-15 lg:pt-0', 'lg:h-[1240px] lg:pb-0' => $screenUrl, 'lg:pb-60' => ! $screenUrl])>
            <div data-pf-field class="pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <img src="{{ asset('images/portfolio/glow.svg') }}" alt="" aria-hidden="true"
                class="pointer-events-none absolute top-[660px] left-1/2 hidden h-[1080px] w-[1680px] max-w-none -translate-x-1/2 -translate-y-1/2 lg:block">

            <div class="relative flex items-start justify-between gap-6 lg:pt-40">
                <p class="shrink-0 font-mono text-[11px] font-medium tracking-[0.14em] whitespace-nowrap text-white/50">{{ slot('portfolio-detail.screens.label', '02 — SCREENS') }}</p>
                @if ($portfolio->screen_caption)
                    <p class="min-w-0 text-right font-serif text-xl text-white italic lg:-mt-2.5 lg:text-[34px]">{{ $portfolio->screen_caption }}</p>
                @endif
            </div>

            @if ($screenUrl)
                <div data-pf-browser class="relative mx-auto mt-8 max-w-[1402px] overflow-hidden rounded-2xl border border-white/12 bg-[#1c1c21] lg:mt-[60px]">
                    <div class="flex items-center gap-2 px-5 py-4">
                        <span class="size-3 rounded-full bg-white/20" aria-hidden="true"></span>
                        <span class="size-3 rounded-full bg-white/20" aria-hidden="true"></span>
                        <span class="size-3 rounded-full bg-white/20" aria-hidden="true"></span>
                        <p class="min-w-0 flex-1 truncate text-center font-mono text-[11px] font-medium tracking-[0.14em] text-white/50 lg:pr-[52px]">{{ $portfolio->title }}@if ($subtitleBar) — {{ $subtitleBar }}@endif</p>
                    </div>
                    <div class="relative">
                    <div class="pf-browser-screen aspect-[1400/820] min-h-[240px] overflow-x-hidden overflow-y-auto bg-[#1c1c21]" data-pf-screen tabindex="0" role="region" aria-label="{{ $portfolio->title }} 화면 캡처">
                        <img src="{{ $screenUrl }}" alt="{{ $portfolio->title }} 화면" loading="lazy" class="block w-full" data-pf-screen-img>
                    </div>
                    </div>
                </div>
            @endif

            @if ($portfolio->site_url)
                <a data-pf-visit href="{{ $portfolio->site_url }}" target="_blank" rel="noopener noreferrer"
                    class="absolute right-5 bottom-8 flex size-24 items-center justify-center rounded-full bg-[#5b18f1] text-center font-kr text-sm leading-[1.3] font-medium tracking-[-0.02em] text-white transition-[scale] hover:scale-105 lg:right-15 lg:bottom-20 lg:size-[130px] lg:text-lg">
                    <span>{{ slot('portfolio-detail.visit.line1', '사이트') }}<br>{{ slot('portfolio-detail.visit.line2', '바로가기') }}</span>
                </a>
            @endif
        </section>
    @endif

    {{-- next project --}}
    @if ($next)
        @php
            $nextUrl = $next->imageUrl('hero') ?? $next->imageUrl('thumbnail');
            $nextWord = $next->wordmark();
            $nextVw = $fit($nextWord, 15.625);
            $wrapNext = $nextVw < 5;
            $nextVw = max($nextVw, 5);
        @endphp
        <a data-pf-next href="{{ route('portfolio.show', $next) }}" aria-label="다음 프로젝트 {{ $next->title }}"
            class="group relative isolate flex min-h-[420px] flex-col justify-between overflow-hidden px-5 py-16 lg:h-[760px] lg:px-15 lg:py-[120px]">
            @if ($nextUrl)
                <img src="{{ $nextUrl }}" alt="" loading="lazy" data-pf-next-photo class="absolute inset-0 -z-10 size-full object-cover">
            @endif
            <div class="absolute inset-0 -z-10 bg-[#09090c]/75"></div>
            <div class="absolute inset-x-0 bottom-0 -z-10 h-[55%] bg-gradient-to-b from-[#09090c]/0 via-[#09090c]/95 to-[#09090c]"></div>

            <p class="font-mono text-xs font-medium tracking-[0.14em] text-white/70">{{ slot('portfolio-detail.next.label', 'NEXT PROJECT') }} — {{ str_pad($nextPosition, 2, '0', STR_PAD_LEFT) }}</p>
            <p data-pf-next-title @class(['-ml-[0.04em] max-w-full font-display text-[length:var(--pf-next)] font-bold tracking-[-0.06em]', 'pf-outline' => $next->hasLatinWordmark(), 'text-white/30' => ! $next->hasLatinWordmark(), 'whitespace-nowrap leading-none' => ! $wrapNext, 'line-clamp-3 leading-[1.1] break-keep' => $wrapNext]) style="--pf-next: min({{ $nextVw }}vw, 300px); --pf-stroke-w: var(--outline-w); --pf-stroke-c: rgb(255 255 255 / calc(0.6 * var(--outline-a)))">{{ $nextWord }}</p>
            <div class="flex items-end justify-between">
                <p class="font-mono text-xs font-medium tracking-[0.14em] text-white/70">{{ str_pad($nextPosition, 2, '0', STR_PAD_LEFT) }} / {{ str_pad($total, 2, '0', STR_PAD_LEFT) }}</p>
                <span data-pf-next-arrow class="flex size-20 items-center justify-center overflow-hidden rounded-full bg-[#5b18f1] transition group-hover:scale-105 lg:size-[122px]">
                    <img src="{{ asset('images/portfolio/icon-arrow-up-right-light.svg') }}" alt="" width="56" height="56" class="size-9 lg:size-14">
                </span>
            </div>
        </a>
    @endif

    @include('site.portfolio._cta', [
        'lead' => slot('portfolio-detail.cta.lead', 'Your project'),
        'trail' => slot('portfolio-detail.cta.trail', 'could be'),
        'italic' => slot('portfolio-detail.cta.italic', 'next'),
        'button' => slot('portfolio-detail.cta.button', '프로젝트 문의하기'),
    ])
    </div>
@endsection
