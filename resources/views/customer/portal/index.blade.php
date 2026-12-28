{{-- 고객 마이페이지 (Figma 333:15712 — 프로젝트 현황 · 확인 요청 · Updates · Files · Estimate · Contact · Account) --}}
@extends('layouts.customer', ['active' => 'project'])

@section('title', '마이페이지')

@section('customer')
    @php
        $step = $project->current_step;
        $stepNo = str_pad((string) $step->value, 2, '0', STR_PAD_LEFT);
    @endphp

    {{-- 진행률 카운트 · 진행 막대 · 구역 등장은 portalPage(GSAP) 가 맡음 --}}
    <div>

    @if (session('status'))
        <p class="mx-5 mt-8 rounded-[10px] border border-line-strong px-4 py-3 text-sm leading-[1.5] text-white md:mx-10 xl:mx-30" role="status">{{ session('status') }}</p>
    @endif

    {{-- 프로젝트 현황 --}}
    <section class="px-5 pt-12 md:px-10 xl:px-30 xl:pt-[72px]">
        <div class="flex flex-col gap-8 md:flex-row md:items-start md:justify-between">
            <div class="flex min-w-0 flex-col gap-3.5">
                <p class="flex items-center gap-3 font-mono text-[13px] text-muted">
                    @if ($previousUrl)
                        <a href="{{ $previousUrl }}" class="transition-colors hover:text-white" aria-label="이전 프로젝트">←</a>
                    @endif
                    <span>{{ str_pad((string) $position, 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $total, 2, '0', STR_PAD_LEFT) }}</span>
                    @if ($nextUrl)
                        <a href="{{ $nextUrl }}" class="transition-colors hover:text-white" aria-label="다음 프로젝트">→</a>
                    @endif
                </p>
                <h1 class="text-[28px] leading-[1.2] font-bold tracking-[-1.32px] text-white md:text-[36px] xl:text-[44px]">{{ $project->title }}</h1>
                <p class="font-sans text-lg leading-[1.2] tracking-[-0.4px] text-sub xl:text-xl">{{ $statusLine }}</p>
            </div>
            <div class="flex shrink-0 flex-col gap-2 md:items-end">
                <p class="font-mono text-[13px] tracking-[0.52px] text-muted">OPEN</p>
                <p class="font-display text-[32px] leading-[1.2] font-semibold tracking-[-0.8px] text-white xl:text-[40px]">{{ $schedule['date'] }}</p>
                <p class="text-[15px] leading-[1.2] tracking-[-0.3px] text-sub">{{ $schedule['dday'] }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-10 pt-10 lg:flex-row lg:items-end lg:justify-between">
            <p class="font-display text-[110px] leading-[0.85] font-bold tracking-[-0.05em] whitespace-nowrap text-white sm:text-[150px] xl:text-[200px]"
                aria-label="진행률 {{ $project->progress }}%">{{ $project->progress }}%</p>

            <div class="flex w-full flex-col items-start pb-4 lg:w-[547px] lg:shrink-0">
                <p class="font-mono text-[13px] leading-[1.2] font-medium tracking-[0.26px] text-accent">STEP {{ $stepNo }} / 07</p>
                <p class="pt-2.5 pb-7 text-3xl leading-[1.2] font-bold tracking-[-1.08px] text-white xl:text-4xl">{{ $step->label() }}</p>
                <div class="flex w-full items-center justify-between gap-4 border-y border-line py-5">
                    @if ($review)
                        <div class="flex min-w-0 flex-col gap-1.5 leading-[1.2]">
                            <p class="text-lg font-medium tracking-[-0.36px] text-white">{{ $rowLabel }} 확인 요청</p>
                            @if ($due)
                                <p class="text-sm tracking-[-0.28px] text-sub">{{ $due }}</p>
                            @endif
                        </div>
                        <x-customer.button :href="$reviewUrl" class="shrink-0">확인하기 →</x-customer.button>
                    @else
                        <p class="py-3 text-base leading-[1.2] tracking-[-0.32px] text-sub">지금 확인하실 요청은 없습니다.</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 7단계 진행 --}}
    <section class="px-5 pt-14 pb-[88px] md:px-10 xl:px-30" aria-label="진행 단계">
        <ol class="-mx-5 flex gap-1 overflow-x-auto px-5 md:-mx-10 md:px-10 xl:mx-0 xl:px-0">
            @foreach ($phases as $phase)
                <x-customer.phase class="min-w-[200px] flex-1" :state="$phase['state']" :no="$phase['no']" :title="$phase['title']"
                    :date="$phase['date']" :check="$phase['check']" :url="$phase['url']" />
            @endforeach
        </ol>
    </section>

    {{-- 확인 요청 --}}
    @if ($review)
        <section id="review" class="scroll-mt-24 border-t border-line px-5 pt-16 pb-20 md:px-10 xl:px-30 xl:pt-[100px] xl:pb-[110px]">
            <div class="flex flex-col items-start gap-7">
                <p class="font-mono text-[13px] leading-[1.2] tracking-[0.52px] text-muted">ACTION — STEP {{ str_pad((string) $review->step_no->value, 2, '0', STR_PAD_LEFT) }}</p>
                <h2 class="text-[28px] leading-[1.3] font-bold tracking-[-0.04em] text-white md:text-5xl xl:text-[52px]">{{ $reviewLabel }}{{ $particle }} 확인해주세요.</h2>
                <p class="text-base leading-[1.65] tracking-[-0.34px] text-sub xl:text-[17px]">{{ $actionLead }}</p>

                @if ($pages->isNotEmpty())
                    {{-- 시안 미리보기: 데스크톱은 나란히, 좁은 화면은 Swiper 로 넘김 --}}
                    <div class="swiper w-full pt-3 pb-2" x-data="previewSlider" aria-label="시안 미리보기">
                        <div class="swiper-wrapper">
                            @foreach ($pages as $preview)
                                <a href="{{ $reviewUrl }}" @class(['swiper-slide group flex min-w-0 flex-col gap-3', 'h-auto! w-[86%]! sm:w-[70%]!' => $pages->count() > 1, 'w-full!' => $pages->count() === 1, 'lg:w-[calc((100%-20px)*0.6704)]!' => $loop->first && $pages->count() > 1, 'lg:w-[calc((100%-20px)*0.3296)]!' => ! $loop->first && $pages->count() > 1])>
                                    <span class="relative block h-[260px] overflow-hidden bg-surface-2 md:h-[420px] xl:h-[600px]">
                                        @if ($preview['image'])
                                            <img src="{{ $preview['image'] }}" alt="{{ $preview['title'] }} 화면 미리보기" loading="lazy" draggable="false"
                                                class="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-[1.02]">
                                        @endif
                                    </span>
                                    <span class="truncate font-mono text-xs tracking-[0.24px] text-muted uppercase" title="{{ $preview['title'] }}">{{ $preview['title'] }} — {{ $review->version }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    @if ($review->kind === \App\Enums\ReviewKind::Design)
                        <x-customer.button :href="$reviewUrl.'?do=approve'">승인하기</x-customer.button>
                        <x-customer.button :href="$reviewUrl.'?do=request'" variant="outline">수정 요청</x-customer.button>
                        <a href="{{ $reviewUrl }}" class="pl-4 text-[15px] font-medium tracking-[-0.3px] text-white underline underline-offset-2">시안 크게 보기 ↗</a>
                    @else
                        <x-customer.button :href="$reviewUrl">{{ $review->kind === \App\Enums\ReviewKind::Final ? '최종 검수하기' : '문서 확인하기' }} →</x-customer.button>
                    @endif
                </div>

                @if ($otherReviews->isNotEmpty())
                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-2 text-sm tracking-[-0.28px] text-muted">
                        <span>다른 확인 요청 {{ $otherReviews->count() }}건</span>
                        @foreach ($otherReviews as $other)
                            <a href="{{ $other['url'] }}" class="text-sub underline underline-offset-2 transition-colors hover:text-white">{{ $other['label'] }}</a>
                        @endforeach
                    </p>
                @endif
            </div>
        </section>
    @endif

    {{-- Updates · Files --}}
    <section id="files" class="scroll-mt-24 grid gap-x-5 gap-y-16 border-t border-line px-5 pt-16 pb-20 md:px-10 lg:grid-cols-2 xl:px-30 xl:pt-[100px] xl:pb-[110px]">
        <div class="min-w-0">
            <x-customer.section-title title="Updates" :tagline="slot('my.updates.tagline', 'What changed.')" />
            @forelse ($updates as $update)
                <div class="flex items-center gap-6 border-t border-line py-[22px] leading-[1.2]">
                    <span class="shrink-0 font-mono text-sm text-muted">{{ $update->created_at->format('m.d') }}</span>
                    <span class="min-w-0 flex-1 text-[17px] tracking-[-0.34px] text-white">{{ $update->title }}</span>
                    <span class="shrink-0 font-mono text-[13px] whitespace-nowrap text-muted">STEP {{ str_pad((string) $update->step_no->value, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
            @empty
                <p class="border-t border-line py-[22px] text-[17px] tracking-[-0.34px] text-muted">아직 올라온 소식이 없습니다.</p>
            @endforelse
        </div>

        <div class="min-w-0">
            <x-customer.section-title title="Files" :tagline="slot('my.files.tagline', 'Deliverables.')" />
            @forelse ($files as $file)
                <a href="{{ $file['href'] }}" @if ($file['external']) target="_blank" rel="noopener" @endif
                    class="flex items-center gap-6 border-t border-line py-[22px] leading-[1.2] transition-colors hover:bg-white/3">
                    <span class="flex min-w-0 flex-1 items-center gap-2.5 text-white">
                        <span class="min-w-0 truncate text-[17px] tracking-[-0.34px]" title="{{ $file['title'] }}">{{ $file['title'] }}</span>
                        @if ($file['new'])
                            <span class="shrink-0 font-display text-xs font-medium tracking-[0.48px]">NEW</span>
                        @endif
                    </span>
                    <span class="shrink-0 font-mono text-[13px] whitespace-nowrap text-muted">{{ $file['meta'] }}</span>
                    <span class="shrink-0 font-display text-xl leading-[26px] font-semibold text-sub" aria-label="{{ $file['external'] ? '새 창에서 열기' : '내려받기' }}">{{ $file['external'] ? '↗' : '↓' }}</span>
                </a>
            @empty
                <p class="border-t border-line py-[22px] text-[17px] tracking-[-0.34px] text-muted">아직 올라온 산출물이 없습니다.</p>
            @endforelse
        </div>
    </section>

    {{-- Estimate · Contact · Account --}}
    <section id="estimate" class="grid scroll-mt-24 gap-y-16 border-t border-line px-5 pt-16 pb-24 md:px-10 lg:grid-cols-[405fr_546fr_405fr] lg:gap-x-16 xl:gap-x-[162px] xl:px-30 xl:pt-[100px] xl:pb-[140px]">
        <div class="flex min-w-0 flex-col items-start">
            <x-customer.section-title title="Estimate" :tagline="slot('my.estimate.tagline', 'Fixed at kickoff.')" />
            <p class="font-display text-[40px] leading-[1.1] font-bold tracking-[-0.03em] whitespace-nowrap text-white xl:text-[56px]">₩{{ number_format($project->estimate_amount) }}</p>
            <p class="text-sm leading-[1.2] tracking-[-0.28px] text-muted">{{ $project->estimate_note ?: slot('my.estimate.note', 'VAT 별도 · 착수 시 확정된 금액') }}</p>
            <div class="h-6"></div>
            <div class="w-full">
                @foreach ($payments as $payment)
                    <div class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px]">
                        <span class="min-w-0 whitespace-pre text-sub">{{ $payment['label'] }}</span>
                        <span @class(['shrink-0 font-medium whitespace-nowrap', 'text-white' => $payment['paid'], 'text-muted' => ! $payment['paid']])>{{ $payment['status'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex min-w-0 flex-col items-start gap-4">
            <x-customer.section-title title="Contact" :tagline="slot('my.contact.tagline', 'Talk to us.')" />
            <p class="text-[22px] leading-[1.4] font-bold tracking-[-0.03em] text-white xl:text-[28px]">{{ slot('my.contact.title', '궁금한 건 바로,
담당자가 직접 답합니다.', 'multiline') }}</p>
            <p class="text-[15px] leading-[1.6] tracking-[-0.3px] text-sub">{{ slot('my.contact.lead', '디자인 · 퍼블리싱 · 개발 어느 단계든 문의할 수 있고, 진행 중에도 추가 의뢰가 가능합니다.') }}</p>
            <div class="flex flex-wrap items-center gap-5 pt-3">
                <x-customer.button :href="route('home').'#contact'" variant="outline">1:1 문의하기</x-customer.button>
                <a href="{{ route('home') }}#contact" class="text-[15px] font-medium tracking-[-0.3px] whitespace-nowrap text-white underline underline-offset-2">추가 의뢰 →</a>
            </div>
        </div>

        @include('customer.portal.partials.account')
    </section>
    </div>
@endsection
