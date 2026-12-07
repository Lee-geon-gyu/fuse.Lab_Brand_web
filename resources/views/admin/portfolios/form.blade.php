{{-- 포트폴리오 등록·수정 (Figma 333:17632). 시안에 없는 상세 화면용 필드는 같은 입력 스타일로 아래에 추가 --}}
@extends('layouts.admin')

@php
    $editing = $portfolio->exists;
    $boardKey = old('board', $portfolio->board?->key ?? 'portfolio');
    $selected = collect(old('categories', $portfolio->categories ?? []));
    $keywords = old('keywords', implode(', ', $portfolio->keywords ?? []));
    $overview = old('overview', $portfolio->overview);
    $published = (bool) old('is_published', $portfolio->is_published);
@endphp

@section('title', $editing ? '포트폴리오 수정' : '포트폴리오 등록')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header :crumb="'ADMIN / 03 · PORTFOLIO › '.($editing ? 'EDIT' : 'NEW')" :title="$editing ? 'Edit project' : 'New project'" :tagline="$editing ? $portfolio->title.', in detail.' : 'Add your work.'"
            description="포트폴리오 등록 · 수정 · 이미지는 JPG · PNG · WEBP · GIF 10MB 이하" />

        @include('admin.posts._errors')

        <form id="portfolio-form" method="post" enctype="multipart/form-data" x-data="portfolioForm({{ mb_strlen((string) $overview) }})"
            action="{{ $editing ? route('admin.portfolios.update', $portfolio) : route('admin.portfolios.store') }}" class="flex flex-col gap-10">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="flex flex-col gap-14 lg:flex-row lg:items-start">
                <div class="flex min-w-0 flex-1 flex-col gap-7">
                    <div class="flex flex-col gap-2">
                        <label for="pf-title" class="ac-label">제목 <b>*</b></label>
                        <input id="pf-title" name="title" value="{{ old('title', $portfolio->title) }}" required maxlength="255" placeholder="KUMU 반려견 브랜드 웹사이트" class="ac-input">
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="pf-project-name" class="ac-label">프로젝트명 (상세 화면)</label>
                        <input id="pf-project-name" name="project_name" value="{{ old('project_name', $portfolio->project_name) }}" maxlength="255" placeholder="애견카페 쿠무 웹 브랜딩" class="ac-input">
                        <p class="text-xs text-muted">비워 두면 제목이 상세 화면에 표시됩니다.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-8 gap-y-4">
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-medium text-white">노출 여부</span>
                            <x-admin.toggle name="is_published" :checked="$published" />
                            <span class="text-sm text-sub">노출</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <label for="pf-board" class="text-sm font-medium text-white">게시판</label>
                            <x-admin.select name="board" id="pf-board" required>
                                @foreach ($boards as $b)
                                    <option value="{{ $b->key }}" @selected($boardKey === $b->key)>{{ $b->name }}</option>
                                @endforeach
                            </x-admin.select>
                        </div>
                    </div>

                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-3 flex gap-1 text-sm"><span class="font-medium text-white">분류</span><span class="text-danger">*</span></legend>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach (\App\Enums\PortfolioCategory::cases() as $case)
                                <label class="ac-chip"><input type="checkbox" name="categories[]" value="{{ $case->value }}" @checked($selected->contains($case->value))>{{ $case->label() }}</label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="grid gap-6 sm:grid-cols-3">
                        @foreach ([['client', 'CLIENT', 'KUMU'], ['type', 'TYPE', 'Brand Website'], ['period', '기간 (DATE)', '2026.09 – 2026.12']] as [$name, $label, $ph])
                            <div class="flex min-w-0 flex-col gap-2">
                                <label for="pf-{{ $name }}" class="ac-label">{{ $label }}</label>
                                <input id="pf-{{ $name }}" name="{{ $name }}" value="{{ old($name, $portfolio->{$name}) }}" maxlength="255" placeholder="{{ $ph }}" class="ac-input">
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="pf-site" class="ac-label">사이트 주소</label>
                        <input id="pf-site" type="url" name="site_url" value="{{ old('site_url', $portfolio->site_url) }}" maxlength="255" placeholder="https://kumu.co.kr" class="ac-input">
                        <p class="ac-hint">주소에 맞는 원본 로고가 상세 대표 화면 중앙에 표시됩니다</p>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <label for="pf-overview" class="flex gap-1 text-sm"><span class="font-medium text-white">소개 (Overview)</span><span class="text-danger">*</span></label>
                        <textarea id="pf-overview" name="overview" rows="7" maxlength="1000" required x-on:input="count = $event.target.value.length" class="ac-textarea min-h-[200px]">{{ $overview }}</textarea>
                        <p class="font-mono text-xs text-muted"><span x-text="count">0</span> / 1000</p>
                    </div>

                    <div class="flex flex-col gap-1 border-t border-line pt-7">
                        <p class="font-display text-xl font-semibold text-white">Detail page</p>
                        <p class="text-[13px] text-muted">상세 화면에 쓰이는 문구입니다. 비워 두면 해당 줄은 보이지 않습니다.</p>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div class="flex min-w-0 flex-col gap-2">
                            <label for="pf-subtitle" class="ac-label">부제 (subtitle)</label>
                            <input id="pf-subtitle" name="subtitle" value="{{ old('subtitle', $portfolio->subtitle) }}" maxlength="255" placeholder="coffee & Bakery." class="ac-input">
                            <p class="ac-hint">큰 워드마크 옆 짧은 문구</p>
                        </div>
                        <div class="flex min-w-0 flex-col gap-2">
                            <label for="pf-tagline" class="ac-label">태그라인 (tagline)</label>
                            <input id="pf-tagline" name="tagline" value="{{ old('tagline', $portfolio->tagline) }}" maxlength="255" placeholder="Brand, web & responsive." class="ac-input">
                            <p class="ac-hint">이탤릭 한 줄</p>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="pf-headline" class="ac-label">헤드라인 (headline)</label>
                        <textarea id="pf-headline" name="headline" rows="2" maxlength="255" placeholder="따뜻한 브랜드를,&#10;가볍게 담았습니다." class="ac-textarea">{{ old('headline', $portfolio->headline) }}</textarea>
                        <p class="ac-hint">줄바꿈으로 두 줄을 나눕니다</p>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="pf-lead" class="ac-label">메인 슬라이드 문구 (lead)</label>
                        <textarea id="pf-lead" name="lead" rows="3" maxlength="500" placeholder="Connecting Runners, Inspiring Every Step.&#10;Turning Everyday Runs into Shared Progress." class="ac-textarea">{{ old('lead', $portfolio->lead) }}</textarea>
                        <p class="ac-hint">메인 포트폴리오 슬라이드 왼쪽 위 문구. 줄바꿈 그대로 보이며 비우면 표시하지 않습니다</p>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="pf-keywords" class="ac-label">키워드</label>
                        <input id="pf-keywords" name="keywords" value="{{ $keywords }}" maxlength="500" placeholder="브랜딩, 반응형, 예약 기능" class="ac-input">
                        <p class="ac-hint">쉼표로 구분</p>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="pf-caption" class="ac-label">대표 화면 설명 (screen_caption)</label>
                        <input id="pf-caption" name="screen_caption" value="{{ old('screen_caption', $portfolio->screen_caption) }}" maxlength="255" placeholder="메인 화면 · 데스크톱" class="ac-input">
                    </div>
                </div>

                <aside class="flex w-full shrink-0 flex-col gap-8 border-line lg:w-[640px] lg:self-stretch lg:border-l lg:pl-10">
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="font-display text-[28px] font-semibold text-white">Images</h2>
                        <p class="font-serif text-base text-muted italic">Thumbnail, hero, detail.</p>
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        @foreach ([['thumbnail', '썸네일', '560×560'], ['hero', '대표 이미지', '1920×1080']] as [$field, $label, $size])
                            <div class="flex min-w-0 flex-col gap-2.5">
                                <div class="flex items-start justify-between"><p class="text-sm font-medium text-white">{{ $label }}</p><p class="font-mono text-xs text-muted">{{ $size }}</p></div>
                                @include('admin.portfolios._image-slot', [
                                    'field' => $field, 'removeField' => 'remove_'.$field, 'preview' => 'aspect-square w-full max-w-[180px]',
                                    'url' => $portfolio->imageUrl($field), 'name' => $portfolio->{$field.'_path'} ? basename($portfolio->{$field.'_path'}) : '',
                                ])
                            </div>
                        @endforeach
                    </div>

                    <div class="flex min-w-0 flex-col gap-2.5">
                        <div class="flex items-start justify-between"><p class="text-sm font-medium text-white">상세 이미지</p><p class="font-mono text-xs text-muted">1280×auto</p></div>
                        @include('admin.portfolios._image-slot', [
                            'field' => 'detail', 'removeField' => 'remove_detail', 'preview' => 'aspect-[2/1] w-full',
                            'url' => $portfolio->imageUrl('detail'), 'name' => $portfolio->detail_path ? basename($portfolio->detail_path) : '',
                        ])
                    </div>
                </aside>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line-strong pt-6">
                <div class="flex items-center gap-6 text-sm">
                    @if ($editing)
                        <button type="submit" form="portfolio-delete" class="text-danger hover:underline" x-on:click="confirm('이 포트폴리오를 삭제할까요?') || $event.preventDefault()">삭제</button>
                        @if (Route::has('portfolio.show'))
                            <a href="{{ route('portfolio.show', $portfolio) }}" target="_blank" rel="noopener" class="text-sub hover:text-white">사이트에서 보기 ↗</a>
                        @endif
                    @endif
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('admin.portfolios.index', ['board' => $boardKey]) }}" class="ac-btn ac-btn--outline">목록</a>
                    <button type="submit" class="ac-btn">저장</button>
                </div>
            </div>
        </form>

        @if ($editing)
            <form id="portfolio-delete" method="post" action="{{ route('admin.portfolios.destroy', $portfolio) }}" class="hidden">@csrf @method('DELETE')</form>
        @endif
    </div>
@endsection
