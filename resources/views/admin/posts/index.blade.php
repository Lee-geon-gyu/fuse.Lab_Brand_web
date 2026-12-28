{{-- 게시판 글 목록 (Figma 333:17119) --}}
@extends('layouts.admin')

@section('title', '게시판')

@section('content')
    @php
        $statusFilter = request('status');
    @endphp
    <div class="flex flex-col gap-10">
        <x-admin.page-header :crumb="'ADMIN / 03'.($current ? ' · BOARD › '.strtoupper($current->key) : '')" title="Board" tagline="All posts, one list."
            :description="($current ? $current->name.' ' : '게시판별 ').'글 목록 · 총 '.number_format($total).'건 · 노출 글만 사이트에 보입니다'" />

        @include('admin.posts._errors')

        <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <nav class="flex flex-wrap gap-x-7 gap-y-3" aria-label="게시판 선택">
                <x-admin.tab :href="route('admin.posts.index')" :active="! $current">전체</x-admin.tab>
                @foreach ($boards as $b)
                    @php $external = $b->type !== \App\Enums\BoardType::List && $b->key !== 'portfolio'; @endphp
                    <x-admin.tab :href="route('admin.posts.index', ['board' => $b->key])" :active="$current?->is($b)">{{ $b->name }}{{ $external ? ' ↗' : '' }}</x-admin.tab>
                @endforeach
            </nav>
            <div class="flex gap-3">
                <a href="{{ route('admin.boards.index') }}" class="ac-btn ac-btn--outline">게시판 관리</a>
                <a href="{{ route('admin.posts.create', $current ? ['board' => $current->key] : []) }}" class="ac-btn">글쓰기</a>
            </div>
        </div>

        <form method="get" action="{{ route('admin.posts.index') }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
            @if ($current)
                <input type="hidden" name="board" value="{{ $current->key }}">
            @endif
            <div class="flex flex-wrap items-center gap-4">
                <x-admin.select name="field" aria-label="검색 범위">
                    @foreach (['all' => '제목+내용', 'title' => '제목', 'author' => '작성자'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('field', 'all') === $value)>{{ $label }}</option>
                    @endforeach
                </x-admin.select>
                <label class="flex w-full items-center gap-3 border-b border-line-strong py-2.5 focus-within:border-white sm:w-[360px]">
                    <span class="text-[15px] text-muted" aria-hidden="true">⌕</span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="검색어를 입력하세요" aria-label="검색어" class="min-w-0 flex-1 bg-transparent text-sm text-white placeholder:text-muted focus:outline-none">
                </label>
                <button type="submit" class="ac-btn ac-btn--outline">검색</button>
                <x-admin.select name="status" aria-label="상태">
                    <option value="">전체 상태</option>
                    @foreach (\App\Enums\PostStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected($statusFilter === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </x-admin.select>
            </div>
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-sub">
                <input type="checkbox" name="visible" value="1" class="ac-check" @checked(request()->boolean('visible')) onchange="this.form.submit()">
                노출된 글만
            </label>
        </form>

        <form method="post" action="{{ route('admin.posts.bulk') }}" x-data="bulkSelect()" x-on:change="sync()" class="flex flex-col">
            @csrf
            <div class="ac-bulk" x-show="count > 0" x-cloak>
                <span class="text-sm font-medium text-accent" x-text="count + '개 선택'"></span>
                <span class="text-line-strong">|</span>
                <button type="submit" name="action" value="show" class="ac-mini">노출</button>
                <button type="submit" name="action" value="hide" class="ac-mini">숨김</button>
                <button type="submit" name="action" value="delete" class="ac-mini ac-mini--danger" x-on:click="confirm('선택한 글을 삭제할까요?') || $event.preventDefault()">삭제</button>
            </div>

            <div class="overflow-x-auto">
                <div class="min-w-[960px]">
                    <div class="ac-head">
                        <span class="relative h-3.5 w-5 shrink-0"><input type="checkbox" class="ac-check absolute top-1/2 left-0 -translate-y-1/2 opacity-0 hover:opacity-100 focus:opacity-100" aria-label="전체 선택" x-on:change="toggleAll($event)"></span>
                        <p class="ac-cell w-[36px]">no.</p>
                        <p class="ac-cell w-[112px]">게시판</p>
                        <p class="ac-cell ac-cell--grow">제목</p>
                        <p class="ac-cell w-[72px]">작성자</p>
                        <p class="ac-cell w-[96px]">등록일</p>
                        <p class="ac-cell w-[48px] text-right">조회</p>
                        <p class="ac-cell w-[48px] text-center">노출</p>
                        <p class="ac-cell w-[40px] text-right"></p>
                    </div>

                    @forelse ($posts as $post)
                        @php
                            $reserved = $post->status === \App\Enums\PostStatus::Scheduled && $post->published_at?->isFuture();
                        @endphp
                        <div class="ac-row">
                            <span class="flex w-5 shrink-0"><input type="checkbox" name="selected[]" value="{{ $post->id }}" class="ac-check" aria-label="{{ $post->title }} 선택"></span>
                            <p class="ac-cell ac-mono w-[36px] text-[13px] text-sub">{{ $posts->total() - ($posts->firstItem() - 1) - $loop->index }}</p>
                            <p class="ac-cell w-[112px] text-sm text-white" title="{{ $post->board->name }}">{{ $post->board->name }}</p>
                            <p class="ac-cell ac-cell--grow flex items-center gap-2 text-sm text-white">
                                @if ($post->is_pinned)
                                    <span class="shrink-0 text-xs text-accent">고정</span>
                                @endif
                                <a href="{{ route('admin.posts.edit', $post) }}" class="min-w-0 truncate hover:underline" title="{{ $post->title }}">{{ $post->title }}</a>
                                @if ($reserved)
                                    <span class="ac-pill shrink-0">예약 {{ $post->published_at->format('m.d H:i') }}</span>
                                @elseif ($post->status === \App\Enums\PostStatus::Draft)
                                    <span class="ac-pill shrink-0">임시저장</span>
                                @endif
                            </p>
                            <p class="ac-cell w-[72px] text-sm text-white" title="{{ $post->user?->name }}">{{ $post->user?->name ?? '관리자' }}</p>
                            <p class="ac-cell ac-mono w-[96px] text-[13px] text-sub">{{ ($post->published_at ?? $post->created_at)->format('Y.m.d') }}</p>
                            <p class="ac-cell ac-mono w-[48px] text-right text-[13px] text-sub">{{ number_format($post->views) }}</p>
                            <div class="flex w-[48px] shrink-0 items-center justify-center">
                                <x-admin.toggle :name="'visible_'.$post->id" :label="$post->title.' 노출'" :checked="$post->status !== \App\Enums\PostStatus::Draft"
                                    x-data="visibilityToggle({{ \Illuminate\Support\Js::from(route('admin.posts.visibility', $post)) }})" x-on:change="save($event)" />
                            </div>
                            <div class="flex w-[40px] shrink-0 items-center justify-end">
                                <button type="submit" name="_method" value="DELETE" formaction="{{ route('admin.posts.destroy', $post) }}" class="ac-mini ac-mini--danger"
                                    x-on:click="confirm('이 글을 삭제할까요?') || $event.preventDefault()">삭제</button>
                            </div>
                        </div>
                    @empty
                        <p class="border-b border-line px-4 py-16 text-center text-sm text-muted">조건에 맞는 글이 없습니다.</p>
                    @endforelse
                </div>
            </div>
        </form>

        {{ $posts->links() }}
    </div>
@endsection
