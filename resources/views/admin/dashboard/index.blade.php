{{-- 관리자 대시보드 (Figma Admin — 대시보드 333:16751). 집계는 App\Services\DashboardStats --}}
@extends('layouts.admin')

@section('title', 'Dashboard')

@php
    $t = $traffic;
    $max = max(1, collect($t['chart'])->max('visitors'));
    $plotHeight = 220;
    $change = $t['visitorChange'];
@endphp

@section('content')
    <div class="flex flex-col gap-10 lg:gap-14">
        <x-admin.page-header crumb="ADMIN / 01" title="Dashboard" tagline="Everything at a glance."
            :description="'fuse.lab 의 '.$month->format('Y').'년 '.$month->format('n').'월 현황 · 방문·챗봇 수치는 10분 간격으로 갱신'" />

        {{-- KPI 네 칸 --}}
        <section aria-label="이번 달 요약" class="grid grid-cols-2 gap-y-8 xl:grid-cols-4 xl:gap-y-0">
            <div class="flex min-w-0 flex-col gap-3 border-t border-accent pt-6 pr-6">
                <p class="flex gap-2 whitespace-nowrap"><span class="font-mono text-xs text-accent">01</span><span class="text-sm font-medium text-sub">{{ $isCurrentMonth ? '이번 달' : $month->format('n월') }} 방문자</span></p>
                <p class="font-display text-5xl font-semibold tracking-[-3px] text-white lg:text-[72px] lg:leading-[80px]">{{ number_format($t['visitors']) }}</p>
                <p class="flex flex-wrap items-center gap-x-2 text-[13px]">
                    @if ($change !== null)
                        <span @class(['font-mono font-medium', 'text-accent' => $change >= 0, 'text-danger' => $change < 0])>{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1) }}%</span>
                    @endif
                    <span class="text-muted">지난달 {{ number_format($t['previousVisitors']) }}명 대비</span>
                </p>
            </div>
            <div class="flex min-w-0 flex-col gap-3 border-t border-line-strong pt-6 pr-6 xl:pl-8">
                <p class="flex gap-2 whitespace-nowrap"><span class="font-mono text-xs text-muted">02</span><span class="text-sm font-medium text-sub">챗봇 사용률</span></p>
                <p class="font-display text-5xl font-semibold tracking-[-3px] text-white lg:text-[72px] lg:leading-[80px] whitespace-nowrap">{{ number_format($t['chatbotRate'], 1) }}%</p>
                <p class="flex flex-wrap items-center gap-x-2 text-[13px]"><span class="font-medium text-white">{{ number_format($t['conversations']) }}명</span><span class="text-muted">방문자 중 챗봇을 연 비율</span></p>
            </div>
            <div class="flex min-w-0 flex-col gap-3 border-t border-line-strong pt-6 pr-6 xl:pl-8">
                <p class="flex gap-2 whitespace-nowrap"><span class="font-mono text-xs text-muted">03</span><span class="text-sm font-medium text-sub">신규 견적문의</span></p>
                <p class="font-display text-5xl font-semibold tracking-[-3px] text-white lg:text-[72px] lg:leading-[80px]">{{ number_format($inquiriesThisMonth) }}</p>
                <p class="flex flex-wrap items-center gap-x-2 text-[13px]"><span class="font-medium text-white">{{ number_format($inquiriesWaiting) }}건</span><span class="text-muted">답변 대기 중</span></p>
            </div>
            <div class="flex min-w-0 flex-col gap-3 border-t border-line-strong pt-6 pr-6 xl:pl-8">
                <p class="flex gap-2 whitespace-nowrap"><span class="font-mono text-xs text-muted">04</span><span class="text-sm font-medium text-sub">관리자 계정</span></p>
                <p class="font-display text-5xl font-semibold tracking-[-3px] text-white lg:text-[72px] lg:leading-[80px]">{{ number_format($admins['total']) }}</p>
                <p class="flex flex-wrap items-center gap-x-2 text-[13px]">
                    <span class="font-medium text-white">{{ number_format($admins['recentLogin']) }}명</span><span class="text-muted">최근 30일 로그인</span>
                    @if ($admins['pending'] > 0)
                        <a href="{{ route('admin.accounts.index', ['status' => 'pending']) }}" class="font-medium text-accent hover:underline">승인 대기 {{ number_format($admins['pending']) }}명 →</a>
                    @endif
                </p>
            </div>
        </section>

        {{-- Visitors 막대 · Chatbot --}}
        <div class="flex flex-col gap-12 xl:flex-row xl:gap-16">
            <section aria-labelledby="visitors-title" class="flex min-w-0 flex-1 flex-col gap-8">
                <div class="flex items-baseline justify-between gap-4 border-b border-line-strong pb-4">
                    <div class="flex min-w-0 items-baseline gap-3">
                        <h2 id="visitors-title" class="shrink-0 font-display text-[32px] font-semibold tracking-[-0.8px] text-white">Visitors</h2>
                        <p class="hidden font-serif text-lg text-muted italic sm:block">Monthly traffic.</p>
                    </div>
                    <div class="-my-3 -mr-3 flex items-center self-center whitespace-nowrap">
                        <a href="{{ route('admin.dashboard', ['month' => $month->subMonth()->format('Y-m')]) }}" aria-label="이전 달" class="grid size-11 place-items-center rounded-lg text-sub hover:bg-white/10 hover:text-white"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M10 3 5 8l5 5"/></svg></a>
                        <form method="get" action="{{ route('admin.dashboard') }}" class="relative flex h-11 items-center rounded-lg px-3 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-white hover:bg-white/10">
                            <span class="font-mono text-[13px] text-white" aria-hidden="true">{{ $month->format('Y.m') }}</span>
                            <input type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" required autocomplete="off" aria-label="조회할 달 선택"
                                class="absolute inset-0 size-full cursor-pointer opacity-0" onchange="if (this.value) { this.form.requestSubmit(); this.value = this.defaultValue }">
                        </form>
                        @if ($isCurrentMonth)
                            <span aria-hidden="true" class="grid size-11 place-items-center rounded-lg text-line-strong"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg></span>
                        @else
                            <a href="{{ route('admin.dashboard', ['month' => $month->addMonth()->format('Y-m')]) }}" aria-label="다음 달" class="grid size-11 place-items-center rounded-lg text-sub hover:bg-white/10 hover:text-white"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m6 3 5 5-5 5"/></svg></a>
                        @endif
                    </div>
                </div>
                <div class="flex h-[277px] items-end gap-2 sm:gap-4" role="img" aria-label="최근 {{ count($t['chart']) }}개월 방문자 수 막대 그래프">
                    @foreach ($t['chart'] as $bar)
                        @php $last = $loop->last; @endphp
                        <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-2.5">
                            @if ($last)
                                <span class="font-mono text-[11px] text-accent">{{ number_format($bar['visitors']) }}</span>
                            @endif
                            <div @class(['w-full rounded-t-[2px]', 'bg-accent' => $last, 'bg-white/14' => ! $last]) style="height: {{ max(2, (int) round($bar['visitors'] / $max * $plotHeight)) }}px" title="{{ $bar['label'] }}월 {{ number_format($bar['visitors']) }}명"></div>
                            <span @class(['font-mono text-[11px]', 'text-white' => $last, 'text-muted' => ! $last])>{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="chatbot-title" class="flex w-full shrink-0 flex-col gap-7 xl:w-[440px]">
                <div class="flex items-baseline justify-between gap-4 border-b border-line-strong pb-4">
                    <div class="flex min-w-0 items-baseline gap-3">
                        <h2 id="chatbot-title" class="font-display text-[32px] font-semibold tracking-[-0.8px] text-white">Chatbot</h2>
                        <p class="font-serif text-lg text-muted italic">Usage rate.</p>
                    </div>
                </div>
                <p class="font-display text-7xl font-semibold tracking-[-4px] text-white lg:text-[96px] lg:leading-[96px]">{{ number_format($t['chatbotRate'], 1) }}%</p>
                <div class="relative h-1 w-full bg-line" role="progressbar" aria-valuenow="{{ $t['chatbotRate'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="챗봇 사용률">
                    <div class="absolute top-0 left-0 h-1 bg-accent" style="width: {{ $t['chatbotRate'] }}%"></div>
                </div>
                <dl class="flex flex-col text-sm whitespace-nowrap">
                    @foreach ([['방문자', number_format($t['visitors']).'명'], ['챗봇 사용', number_format($t['conversations']).'명'], ['AI 답변', number_format($t['aiReplies']).'회'], ['문의 전환', number_format($t['converted']).'건 · '.number_format($t['conversionRate'], 1).'%']] as [$label, $value])
                        <div class="flex items-start justify-between border-b border-line py-3.5">
                            <dt class="text-sub">{{ $label }}</dt>
                            <dd class="font-medium text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if (Route::has('admin.chatbot.edit'))
                    <a href="{{ route('admin.chatbot.edit') }}" class="text-sm font-medium text-white underline underline-offset-4">챗봇 관리 바로가기 →</a>
                @endif
            </section>
        </div>

        {{-- Inquiries · Posts 최근 목록 --}}
        <div class="flex flex-col gap-12 xl:flex-row xl:gap-16">
            <section aria-labelledby="inquiries-title" class="flex min-w-0 flex-1 flex-col gap-2">
                <div class="flex items-baseline justify-between gap-4 border-b border-line-strong pb-4">
                    <div class="flex min-w-0 items-baseline gap-3">
                        <h2 id="inquiries-title" class="font-display text-[32px] font-semibold tracking-[-0.8px] text-white">Inquiries</h2>
                        <p class="font-serif text-lg text-muted italic">Latest requests.</p>
                    </div>
                    <a href="{{ route('admin.inquiries.index') }}" class="text-[13px] whitespace-nowrap text-sub hover:text-white">전체 보기 →</a>
                </div>
                <div class="flex flex-col">
                    <div class="flex items-center gap-4 border-b border-line-strong px-3 pt-3.5 pb-3 text-xs whitespace-nowrap text-muted sm:gap-6">
                        <span class="w-8 shrink-0">no.</span>
                        <span class="w-16 shrink-0">작성자</span>
                        <span class="hidden w-[100px] shrink-0 sm:block xl:hidden min-[106rem]:block">회사명</span>
                        <span class="min-w-0 flex-1">문의내용</span>
                        <span class="hidden w-12 shrink-0 sm:block xl:hidden min-[90rem]:block">접수일</span>
                        <span class="w-20 shrink-0">상태</span>
                    </div>
                    @forelse ($recentInquiries as $inquiry)
                        <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="flex items-center gap-4 border-b border-line px-3 py-[18px] whitespace-nowrap hover:bg-surface-2 sm:gap-6">
                            <span class="w-8 shrink-0 truncate font-mono text-[13px] text-sub">{{ $inquiry->id }}</span>
                            <span class="w-16 shrink-0 truncate text-sm text-white" title="{{ $inquiry->name }}">{{ $inquiry->name }}</span>
                            <span class="hidden w-[100px] shrink-0 truncate text-sm text-white sm:block xl:hidden min-[106rem]:block" title="{{ $inquiry->company }}">{{ $inquiry->company ?: '—' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-white" title="{{ $inquiry->message }}">{{ $inquiry->message }}</span>
                            <span class="hidden w-12 shrink-0 truncate font-mono text-[13px] text-sub sm:block xl:hidden min-[90rem]:block">{{ $inquiry->created_at->format('m.d') }}</span>
                            <span class="flex w-20 shrink-0 items-center"><x-admin.inquiry-status :status="$inquiry->status" /></span>
                        </a>
                    @empty
                        <p class="border-b border-line py-10 text-center text-sm text-muted">아직 접수된 견적문의가 없습니다.</p>
                    @endforelse
                </div>
            </section>

            <section aria-labelledby="posts-title" class="flex min-w-0 flex-1 flex-col gap-2">
                <div class="flex items-baseline justify-between gap-4 border-b border-line-strong pb-4">
                    <div class="flex min-w-0 items-baseline gap-3">
                        <h2 id="posts-title" class="font-display text-[32px] font-semibold tracking-[-0.8px] text-white">Posts</h2>
                        <p class="font-serif text-lg text-muted italic">Latest updates.</p>
                    </div>
                    @if (Route::has('admin.posts.index'))
                        <a href="{{ route('admin.posts.index') }}" class="text-[13px] whitespace-nowrap text-sub hover:text-white">전체 보기 →</a>
                    @endif
                </div>
                <div class="flex flex-col">
                    <div class="flex items-center gap-4 border-b border-line-strong px-3 pt-3.5 pb-3 text-xs whitespace-nowrap text-muted sm:gap-6">
                        <span class="w-8 shrink-0">no.</span>
                        <span class="hidden w-24 shrink-0 sm:block">게시판</span>
                        <span class="min-w-0 flex-1">제목</span>
                        <span class="hidden w-12 shrink-0 sm:block xl:hidden 2xl:block">등록일</span>
                        <span class="hidden w-10 shrink-0 text-right sm:block xl:hidden 2xl:block">조회</span>
                        <span class="w-12 shrink-0 text-right">노출</span>
                    </div>
                    @forelse ($recentPosts as $post)
                        @php
                            $visible = in_array($post->status, [\App\Enums\PostStatus::Published, \App\Enums\PostStatus::Scheduled], true) && (! $post->published_at || $post->published_at->isPast());
                            $state = $visible ? '노출' : ($post->status === \App\Enums\PostStatus::Scheduled ? '예약' : '숨김');
                            $editUrl = match ($post->board?->type) {
                                \App\Enums\BoardType::List => route('admin.posts.edit', $post),
                                \App\Enums\BoardType::Table => route('admin.boards.table.edit', $post->board),
                                default => null,
                            };
                        @endphp
                        <{{ $editUrl ? 'a' : 'div' }} @if ($editUrl) href="{{ $editUrl }}" @endif class="flex items-center gap-4 border-b border-line px-3 py-[18px] whitespace-nowrap hover:bg-surface-2 sm:gap-6">
                            <span class="w-8 shrink-0 truncate font-mono text-[13px] text-sub">{{ $post->id }}</span>
                            <span class="hidden w-24 shrink-0 truncate text-sm text-white sm:block" title="{{ $post->board?->name }}">{{ $post->board?->name ?? '—' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-white" title="{{ $post->title }}">{{ $post->title }}</span>
                            <span class="hidden w-12 shrink-0 truncate font-mono text-[13px] text-sub sm:block xl:hidden 2xl:block">{{ $post->created_at->format('m.d') }}</span>
                            <span class="hidden w-10 shrink-0 truncate text-right font-mono text-[13px] text-sub sm:block xl:hidden 2xl:block">{{ number_format($post->views) }}</span>
                            <span @class(['w-12 shrink-0 text-right text-[13px]', 'text-white' => $visible, 'text-muted' => ! $visible])>{{ $state }}</span>
                        </{{ $editUrl ? 'a' : 'div' }}>
                    @empty
                        <p class="border-b border-line py-10 text-center text-sm text-muted">등록된 게시글이 없습니다.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
