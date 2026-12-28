{{-- 관리자 서브페이지 목록 (Figma 333:17712) --}}
@extends('layouts.admin')

@section('title', '서브페이지 관리')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header crumb="ADMIN / 05" title="Subpages" tagline="Pages you can shape."
            :description="'기존 Blade 페이지 + 직접 만든 페이지 · 총 '.$counts['all'].'개'">
            <form method="post" action="{{ route('admin.pages.sync') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-line-strong px-4 py-2.5 text-[13px] text-sub hover:border-sub hover:text-white"
                    title="Blade 소스의 slot() 문구를 다시 읽어 각 페이지의 문구 칸을 맞춥니다">문구 다시 읽기</button>
            </form>
        </x-admin.page-header>

        {{-- 새 서브페이지 --}}
        <form method="post" data-push action="{{ route('admin.pages.store') }}"
            class="flex flex-col gap-6 overflow-hidden rounded-xl border border-line bg-surface px-6 py-7 lg:flex-row lg:items-end lg:px-8">
            @csrf
            <div class="flex shrink-0 flex-col gap-1.5 whitespace-nowrap lg:w-[200px] lg:pb-1.5">
                <p class="font-display text-2xl font-semibold text-white">New page</p>
                <p class="font-serif text-base text-muted italic">Starts hidden.</p>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-2">
                <label for="page-title" class="flex items-center gap-1 text-[15px] font-medium tracking-[-0.3px] text-white">이름 <span class="text-danger">*</span></label>
                <input id="page-title" name="title" type="text" value="{{ old('title') }}" maxlength="100" required placeholder="회사 소개"
                    class="h-[52px] w-full border-b border-white/30 bg-transparent text-base tracking-[-0.32px] text-white placeholder:text-white/40 focus:border-accent focus:outline-none">
                @error('title')<p class="text-[13px] text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-2">
                <label for="page-slug" class="flex items-center gap-1 text-[15px] font-medium tracking-[-0.3px] text-white">주소 <span class="text-danger">*</span></label>
                <div class="flex h-[52px] items-center border-b border-white/30 focus-within:border-accent">
                    <span class="text-base tracking-[-0.32px] text-white/40">/page/</span>
                    <input id="page-slug" name="slug" type="text" value="{{ old('slug') }}" maxlength="50" required placeholder="about" autocomplete="off"
                        class="min-w-0 flex-1 bg-transparent text-base tracking-[-0.32px] text-white placeholder:text-white/40 focus:outline-none">
                </div>
                @error('slug')
                    <p class="text-[13px] text-danger">{{ $message }}</p>
                @else
                    <p class="text-[13px] tracking-[-0.26px] text-white/45">영문 소문자 · 숫자 · -</p>
                @enderror
            </div>

            <div class="shrink-0 lg:pb-6">
                <button type="submit" class="w-full rounded-[10px] bg-accent px-7 py-4 text-base font-medium tracking-[-0.32px] whitespace-nowrap text-white hover:brightness-110 lg:w-auto">새 서브페이지 만들기</button>
            </div>
        </form>

        {{-- 거름 탭 + 표 --}}
        <div class="flex flex-col gap-10">
            <nav class="flex gap-7" aria-label="종류">
                <x-admin.tab :href="route('admin.pages.index')" :active="$kind === null">전체 {{ $counts['all'] }}</x-admin.tab>
                <x-admin.tab :href="route('admin.pages.index', ['kind' => 'blade'])" :active="$kind === 'blade'">기존 페이지 {{ $counts['blade'] }}</x-admin.tab>
                <x-admin.tab :href="route('admin.pages.index', ['kind' => 'custom'])" :active="$kind === 'custom'">만든 페이지 {{ $counts['custom'] }}</x-admin.tab>
            </nav>

            <div class="overflow-x-auto">
                <div class="lg:min-w-[1080px]">
                    <div class="hidden items-center gap-6 border-b border-line-strong px-4 pt-3.5 pb-3 text-xs whitespace-nowrap text-muted lg:flex">
                        <p class="min-w-0 flex-1">이름</p>
                        <p class="w-[220px] shrink-0">주소</p>
                        <p class="w-[120px] shrink-0">종류</p>
                        <p class="w-[48px] shrink-0">문구</p>
                        <p class="w-[132px] shrink-0">최종 수정</p>
                        <p class="w-[80px] shrink-0">상태</p>
                        <p class="w-[200px] shrink-0 text-right">관리</p>
                    </div>

                    @forelse ($pages as $page)
                        @php
                            $isCustom = $page->kind === 'custom';
                            $viewable = ! str_contains($page->path, '{');
                        @endphp
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2.5 border-b border-line px-4 py-[18px] lg:flex-nowrap">
                            <p class="w-full min-w-0 truncate text-sm text-white lg:w-auto lg:flex-1" title="{{ $page->title }}">{{ $page->title }}</p>
                            <p class="min-w-0 truncate font-mono text-[13px] text-sub lg:w-[220px] lg:shrink-0" title="{{ $page->path }}">{{ $page->path }}</p>
                            <div class="flex shrink-0 items-center lg:w-[120px]">
                                <span @class(['rounded-full border px-2.5 py-1 text-xs whitespace-nowrap', 'border-accent text-accent' => $isCustom, 'border-line-strong text-sub' => ! $isCustom])>{{ $isCustom ? '만든 페이지' : '기존 페이지' }}</span>
                            </div>
                            <p class="hidden w-[48px] shrink-0 font-mono text-[13px] text-sub lg:block">{{ $isCustom ? '—' : $page->slots_count }}</p>
                            <p class="hidden w-[132px] shrink-0 font-mono text-xs whitespace-nowrap text-muted lg:block">{{ $page->updated_at?->format('Y.m.d H:i') }}</p>
                            <div class="flex shrink-0 items-center lg:w-[80px]">
                                @if ($page->is_published)
                                    <span class="inline-flex items-center gap-2 text-[13px] font-medium whitespace-nowrap text-white">
                                        <img src="{{ asset('images/ui/admin-indicator-active.svg') }}" alt="" width="6" height="6" class="size-1.5">노출
                                    </span>
                                @else
                                    <x-admin.status tone="muted">숨김</x-admin.status>
                                @endif
                            </div>
                            <div class="flex w-full shrink-0 items-center gap-4 text-[13px] whitespace-nowrap lg:w-[200px] lg:justify-end">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="text-white hover:underline">편집</a>
                                @if ($viewable)
                                    <a href="{{ url($page->path) }}" target="_blank" rel="noopener" class="text-sub hover:text-white">보기 ↗</a>
                                @else
                                    <span class="text-line-strong" title="주소에 가변 구간이 있어 바로 열 수 없습니다">보기 불가</span>
                                @endif
                                @if ($isCustom)
                                    <form method="post" action="{{ route('admin.pages.destroy', $page) }}"
                                        x-data @submit="if (! confirm(@js('‘'.$page->title.'’ 페이지를 삭제할까요? 되돌릴 수 없습니다.'))) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-danger hover:underline">삭제</button>
                                    </form>
                                @else
                                    <span class="text-line-strong">삭제 불가</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="border-b border-line px-4 py-14 text-center text-sm text-muted">페이지가 없습니다.</p>
                    @endforelse
                </div>
            </div>

            <p class="text-[13px] leading-5 text-muted">기존 페이지는 문구 · CSS · JS 와 Blade 소스(백업 되돌리기 가능)를 수정할 수 있고 삭제할 수 없습니다. 만든 페이지는 숨김 상태로 시작합니다.</p>
        </div>
    </div>
@endsection
