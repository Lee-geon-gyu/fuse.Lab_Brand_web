{{-- 포트폴리오 목록 (Figma 333:17475) --}}
@extends('layouts.admin')

@section('title', '포트폴리오')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header :crumb="'ADMIN / 03 · BOARD › '.strtoupper($board->key)" title="Portfolio" tagline="Selected work, in order."
            :description="'포트폴리오 목록 · 상세 페이지 · 총 '.$counts['all'].'건 · 순서대로 사이트에 노출'" />

        @include('admin.posts._errors')

        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <nav class="flex flex-wrap gap-x-7 gap-y-3" aria-label="분류">
                <x-admin.tab :href="route('admin.portfolios.index', ['board' => $board->key])" :active="! $category">전체 {{ $counts['all'] }}</x-admin.tab>
                @foreach (\App\Enums\PortfolioCategory::cases() as $case)
                    <x-admin.tab :href="route('admin.portfolios.index', ['board' => $board->key, 'category' => $case->value])" :active="$category === $case">{{ $case->label() }} {{ $counts[$case->value] }}</x-admin.tab>
                @endforeach
            </nav>
            <div class="flex flex-wrap items-center gap-4">
                @if ($boards->count() > 1)
                    @foreach ($boards->where('id', '!=', $board->id) as $other)
                        <a href="{{ route('admin.portfolios.index', ['board' => $other->key]) }}" class="text-[13px] text-sub hover:text-white">{{ $other->name }} ↗</a>
                    @endforeach
                @endif
                <a href="{{ route('admin.posts.index') }}" class="text-[13px] text-sub hover:text-white">← 게시판 목록</a>
                <button type="submit" form="portfolio-list" formaction="{{ route('admin.portfolios.reorder') }}" class="ac-btn ac-btn--outline">순서 저장</button>
                <a href="{{ route('admin.portfolios.create', ['board' => $board->key]) }}" class="ac-btn">등록</a>
            </div>
        </div>

        <form id="portfolio-list" method="post" action="{{ route('admin.portfolios.bulk') }}" x-data="rowList()" x-on:change="sync()" class="flex flex-col gap-10">
            @csrf
            <div class="ac-bulk" x-show="count > 0" x-cloak>
                <span class="text-sm font-medium text-accent" x-text="count + '개 선택'"></span>
                <span class="text-line-strong">|</span>
                <button type="submit" name="action" value="show" class="ac-mini">노출</button>
                <button type="submit" name="action" value="hide" class="ac-mini">숨김</button>
                <button type="submit" name="action" value="delete" class="ac-mini ac-mini--danger" x-on:click="confirm('선택한 포트폴리오를 삭제할까요?') || $event.preventDefault()">삭제</button>
            </div>

            <div class="overflow-x-auto">
                <div class="min-w-[880px]">
                    <div class="ac-head">
                        <span class="relative h-3.5 w-5 shrink-0"><input type="checkbox" class="ac-check absolute top-1/2 left-0 -translate-y-1/2 opacity-0 hover:opacity-100 focus:opacity-100" aria-label="전체 선택" x-on:change="toggleAll($event)"></span>
                        <p class="ac-cell w-[64px]">순서</p>
                        <p class="ac-cell w-[72px]">썸네일</p>
                        <p class="ac-cell ac-cell--grow">제목</p>
                        <p class="ac-cell w-[96px]">분류</p>
                        <p class="ac-cell w-[48px] text-center">노출</p>
                        <p class="ac-cell w-[120px] text-right"></p>
                    </div>

                    <div x-ref="rows">
                        @forelse ($items as $item)
                            @php
                                $cats = collect($item->categories ?? [])->map(fn ($v) => \App\Enums\PortfolioCategory::tryFrom($v)?->label() ?? $v)->implode(', ');
                                $host = $item->site_url ? preg_replace('#^https?://(www\.)?#', '', rtrim($item->site_url, '/')) : null;
                                $sub = collect([$item->client ? mb_strtoupper($item->client) : null, $host ?? $item->type])->filter()->implode(' · ');
                            @endphp
                            <div class="ac-row ac-row--tall" data-row>
                                <input type="hidden" name="order[]" value="{{ $item->id }}">
                                <span class="flex w-5 shrink-0"><input type="checkbox" name="selected[]" value="{{ $item->id }}" class="ac-check" aria-label="{{ $item->title }} 선택"></span>
                                <div class="flex w-[64px] shrink-0 items-center gap-3">
                                    <span class="ac-mono text-[13px] text-muted" data-no>{{ sprintf('%02d', $loop->iteration) }}</span>
                                    <span class="ac-move">
                                        <button type="button" x-on:click="move($event, -1)" aria-label="{{ $item->title }} 위로">▲</button>
                                        <button type="button" x-on:click="move($event, 1)" aria-label="{{ $item->title }} 아래로">▼</button>
                                    </span>
                                </div>
                                <div class="relative size-[72px] shrink-0 overflow-hidden rounded-md bg-surface-2">
                                    @if ($url = $item->imageUrl('thumbnail'))
                                        <img src="{{ $url }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                                    @endif
                                </div>
                                <div class="ac-cell ac-cell--grow flex flex-col gap-1">
                                    <a href="{{ route('admin.portfolios.edit', $item) }}" class="truncate text-[15px] font-medium text-white hover:underline" title="{{ $item->title }}">{{ $item->title }}</a>
                                    @if ($sub !== '')
                                        <p class="ac-mono truncate text-xs text-muted" title="{{ $sub }}">{{ $sub }}</p>
                                    @endif
                                </div>
                                <p class="ac-cell w-[96px] font-display text-sm text-sub" title="{{ $cats }}">{{ $cats }}</p>
                                <div class="flex w-[48px] shrink-0 items-center justify-center">
                                    <x-admin.toggle :name="'visible_'.$item->id" :label="$item->title.' 노출'" :checked="$item->is_published"
                                        x-data="visibilityToggle({{ \Illuminate\Support\Js::from(route('admin.portfolios.visibility', $item)) }})" x-on:change="save($event)" />
                                </div>
                                <div class="flex w-[120px] shrink-0 items-center justify-end gap-3 text-[13px]">
                                    <a href="{{ route('admin.portfolios.edit', $item) }}" class="text-white hover:underline">수정</a>
                                    @if (Route::has('portfolio.show'))
                                        <a href="{{ route('portfolio.show', $item) }}" target="_blank" rel="noopener" class="text-sub hover:text-white">보기 ↗</a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="border-b border-line px-4 py-16 text-center text-sm text-muted">등록된 포트폴리오가 없습니다.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
