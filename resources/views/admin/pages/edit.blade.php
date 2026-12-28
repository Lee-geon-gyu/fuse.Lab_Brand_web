{{-- 관리자 서브페이지 편집 (Figma 333:17834). 문구 · HTML · CSS · JS · 소스 · 설정 탭 + 오른쪽 Page 패널 --}}
@extends('layouts.admin')

@php
    $isBlade = $page->kind === 'blade';
    $heading = data_get($page->meta, 'heading') ?: $page->title;
    $viewable = ! str_contains($page->path, '{');
    $tabLabels = ['slots' => '문구 '.$page->slots->count(), 'html' => 'HTML', 'css' => 'CSS', 'js' => 'JS', 'source' => '소스', 'settings' => '설정'];
    $typeLabels = \App\Services\Pages\SlotScanner::TYPES;
    $cssLines = preg_split('/\R/', rtrim((string) $page->css)) ?: [];
    $cssLines = $cssLines === [''] ? [] : $cssLines;
@endphp

@section('title', $heading.' 편집')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header crumb="ADMIN / 05 · SUBPAGES › EDIT" :title="$heading" tagline="Edit the words, keep the code."
            :description="$page->path.' · '.($isBlade ? '기존 Blade 페이지 · 문구는 slot() 으로 표시된 칸만 보입니다' : '만든 페이지 · '.($page->is_published ? '공개' : '숨김 (관리자만 볼 수 있음)'))" />

        @php $summary = collect($errors->messages())->except('source')->flatten(); @endphp
        @if ($summary->isNotEmpty())
            <ul role="alert" class="flex flex-col gap-1 rounded-lg bg-danger/8 px-4 py-3 text-[13px] leading-5 text-[#ff9a9a]">
                @foreach ($summary as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <div x-data="pageEditor({ tab: @js($tab) })" class="flex flex-col gap-10">
            {{-- 탭 줄 --}}
            <div class="flex flex-wrap items-end justify-between gap-x-6 border-b border-line">
                <div class="flex flex-wrap gap-x-8" role="tablist">
                    @foreach ($tabs as $name)
                        <button type="button" role="tab" :aria-selected="tab === @js($name)" @click="show(@js($name))"
                            class="-mb-px flex flex-col pb-2.5 text-sm whitespace-nowrap"
                            :class="tab === @js($name) ? 'border-b border-white font-medium text-white' : 'text-muted hover:text-sub'">{{ $tabLabels[$name] }}</button>
                    @endforeach
                </div>
                <div class="flex items-center gap-3 pb-2.5">
                    <a href="{{ $listUrl }}" class="text-[13px] whitespace-nowrap text-sub hover:text-white">목록</a>
                    @if ($viewable)
                        <a href="{{ url($page->path) }}" target="_blank" rel="noopener" class="text-[13px] whitespace-nowrap text-sub hover:text-white">{{ $page->is_published ? '사이트에서 보기' : '미리보기' }} ↗</a>
                    @endif
                    <button type="submit" form="page-form" x-show="tab !== 'source'"
                        class="h-11 rounded-lg bg-accent px-6 text-sm font-medium whitespace-nowrap text-white hover:brightness-110">저장</button>
                </div>
            </div>

            <div class="flex flex-col gap-10 lg:flex-row lg:items-start lg:gap-14">
                <div class="min-w-0 flex-1">
                    <form id="page-form" method="post" action="{{ route('admin.pages.update', $page) }}" data-guard @if (collect($errors->keys())->contains(fn ($key) => $key !== 'source')) data-dirty @endif>
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tab" :value="tab" value="{{ $tab }}">

                        {{-- 문구 --}}
                        @if ($isBlade)
                            <section x-show="tab === 'slots'" @if ($tab !== 'slots') x-cloak @endif>
                                @forelse ($page->slots as $slot)
                                    @php
                                        $field = 'slots['.$slot->id.']';
                                        $current = old('slots.'.$slot->id, $slot->value ?? $slot->default_value);
                                        $isHtml = $slot->type === 'html';
                                        $fieldClass = 'w-full rounded-lg border border-line-strong bg-transparent px-4 py-3 text-[15px] leading-6 text-white focus:border-accent focus:outline-none';
                                    @endphp
                                    <div class="flex flex-col gap-3 border-b border-line py-5 sm:flex-row sm:gap-8">
                                        <div class="flex shrink-0 flex-col items-start gap-2 sm:w-[260px]">
                                            <p class="w-full truncate font-mono text-[13px] text-white" title="{{ $slot->key }}">{{ $slot->key }}</p>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span @class(['rounded-full border px-2.5 py-1 text-xs whitespace-nowrap', 'border-accent text-accent' => $isHtml, 'border-line-strong text-sub' => ! $isHtml])>{{ $slot->type }}</span>
                                                @unless (in_array($slot->key, $foundKeys, true))
                                                    <span class="text-xs text-muted" title="소스에서 이 문구를 찾을 수 없습니다. 저장된 값이 있어 남겨 두었습니다.">소스에 없음</span>
                                                @endunless
                                            </div>
                                        </div>
                                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                                            @if ($slot->type === 'text')
                                                <input x-ref="slot{{ $slot->id }}" name="{{ $field }}" type="text" aria-label="{{ $slot->key }}" value="{{ $current }}" maxlength="{{ $typeLabels['text'][1] }}" class="{{ $fieldClass }}">
                                            @else
                                                <textarea x-ref="slot{{ $slot->id }}" name="{{ $field }}" aria-label="{{ $slot->key }}" rows="{{ $isHtml ? 4 : 3 }}" maxlength="{{ $typeLabels[$slot->type][1] ?? 5000 }}"
                                                    @class([$fieldClass, 'min-h-24 resize-y', 'font-mono !text-[13px]' => $isHtml])>{{ $current }}</textarea>
                                            @endif
                                            <p class="truncate text-xs text-muted" title="{{ $slot->default_value }}">기본값: {{ $slot->default_value === '' ? '(없음)' : $slot->default_value }}</p>
                                            @error('slots.'.$slot->id)<p class="text-[13px] text-danger">{{ $message }}</p>@enderror
                                        </div>
                                        <button type="button" class="shrink-0 self-start text-[13px] whitespace-nowrap text-sub hover:text-white"
                                            data-touch @click="resetSlot($refs.slot{{ $slot->id }}, @js($slot->default_value))">기본값으로</button>
                                    </div>
                                @empty
                                    <p class="border-b border-line py-10 text-sm leading-6 text-muted">이 페이지의 Blade 소스에서 <code class="font-mono text-sub">slot('{{ $page->key }}.영역.이름', '기본 문구')</code> 로 표시한 문구를 찾지 못했습니다.</p>
                                @endforelse
                                <p class="py-5 text-xs text-muted">입력을 비우거나 기본값과 같게 저장하면 기본 문구를 씁니다.</p>
                            </section>
                        @endif

                            <section x-show="tab === 'html'" @if ($tab !== 'html') x-cloak @endif>
                                @include('admin.pages.partials.code', ['name' => 'html', 'label' => 'HTML', 'value' => $page->html, 'placeholder' => '<section>...</section>', 'help' => $isBlade ? '기존 화면 본문 바로 아래(푸터 위)에 덧붙는 HTML 블록입니다. 기존 본문은 소스 탭에서 고칩니다.' : '페이지 본문 전체입니다. 사이트 헤더·푸터 사이에 그대로 들어갑니다.'])
                            </section>


                        <section x-show="tab === 'css'" @if ($tab !== 'css') x-cloak @endif>
                            @include('admin.pages.partials.code', ['name' => 'css', 'label' => 'CSS', 'value' => $page->css, 'placeholder' => '.my-section { padding: 40px; }', 'help' => '이 페이지에만 적용되는 CSS 입니다. <head> 의 <style> 로 들어갑니다 (공통 CSS 뒤).'])
                        </section>

                        <section x-show="tab === 'js'" @if ($tab !== 'js') x-cloak @endif>
                            @include('admin.pages.partials.code', ['name' => 'js', 'label' => 'JS', 'value' => $page->js, 'placeholder' => "document.querySelector('...')", 'help' => '이 페이지에만 실행되는 JS 입니다. <body> 끝(공통 스크립트 뒤)의 <script> 로 들어갑니다.'])
                        </section>

                        {{-- 설정 --}}
                        <section x-show="tab === 'settings'" @if ($tab !== 'settings') x-cloak @endif>
                            @php
                                $row = 'flex flex-col gap-3 border-b border-line py-5 sm:flex-row sm:gap-8';
                                $label = 'shrink-0 text-[13px] text-sub sm:w-[200px] sm:pt-3';
                                $input = 'w-full rounded-lg border border-line-strong bg-transparent px-4 py-3 text-[15px] leading-6 text-white focus:border-accent focus:outline-none';
                            @endphp
                            <div class="{{ $row }}">
                                <label for="page-name" class="{{ $label }}">이름</label>
                                <div class="flex min-w-0 max-w-[640px] flex-1 flex-col gap-2">
                                    <input id="page-name" name="title" type="text" value="{{ old('title', $page->title) }}" maxlength="100" required class="{{ $input }}">
                                    <p class="text-xs text-muted">관리 목록에 보이는 이름{{ $isBlade ? '입니다.' : '이자 브라우저 탭 제목의 기본값입니다.' }}</p>
                                </div>
                            </div>
                            @unless ($isBlade)
                                <div class="{{ $row }}">
                                    <label for="page-slug" class="{{ $label }}">주소</label>
                                    <div class="flex min-w-0 max-w-[640px] flex-1 flex-col gap-2">
                                        <div class="flex items-center rounded-lg border border-line-strong focus-within:border-accent">
                                            <span class="pl-4 font-mono text-[14px] text-muted">/page/</span>
                                            <input id="page-slug" name="slug" type="text" value="{{ old('slug', $page->key) }}" maxlength="50" required autocomplete="off"
                                                class="min-w-0 flex-1 bg-transparent py-3 pr-4 font-mono text-[14px] text-white focus:outline-none">
                                        </div>
                                        <p class="text-xs text-muted">영문 소문자 · 숫자 · - . 바꾸면 이전 주소는 열리지 않습니다.</p>
                                    </div>
                                </div>
                                <div class="{{ $row }}">
                                    <span class="{{ $label }}">공개</span>
                                    <div class="flex min-w-0 max-w-[640px] flex-1 flex-col gap-2 sm:pt-2">
                                        <x-admin.toggle name="is_published" label="페이지 노출" :checked="(bool) old('is_published', $page->is_published)" />
                                        <p class="text-xs text-muted">끄면 방문자에게는 404 이고 관리자만 미리볼 수 있습니다.</p>
                                    </div>
                                </div>
                                <div class="{{ $row }}">
                                    <label for="page-seo-title" class="{{ $label }}">SEO 제목</label>
                                    <div class="flex min-w-0 max-w-[640px] flex-1 flex-col gap-2">
                                        <input id="page-seo-title" name="seo_title" type="text" value="{{ old('seo_title', data_get($page->meta, 'seo_title')) }}" maxlength="120" class="{{ $input }}">
                                        <p class="text-xs text-muted">비우면 이름을 브라우저 탭 제목으로 씁니다.</p>
                                    </div>
                                </div>
                                <div class="{{ $row }}">
                                    <label for="page-seo-description" class="{{ $label }}">SEO 설명</label>
                                    <div class="flex min-w-0 max-w-[640px] flex-1 flex-col gap-2">
                                        <textarea id="page-seo-description" name="seo_description" rows="3" maxlength="300" class="{{ $input }} min-h-24 resize-y">{{ old('seo_description', data_get($page->meta, 'seo_description')) }}</textarea>
                                        <p class="text-xs text-muted">검색 결과·공유 미리보기에 쓰이는 설명 (300자 이내).</p>
                                    </div>
                                </div>
                            @else
                                <div class="{{ $row }}">
                                    <span class="{{ $label }}">주소</span>
                                    <p class="min-w-0 flex-1 truncate font-mono text-[14px] text-sub sm:pt-3">{{ $page->path }}</p>
                                </div>
                            @endunless
                        </section>
                    </form>

                    {{-- 소스 (Blade 파일 직접 편집): 저장 폼과 따로 보냄 --}}
                    @if ($sourceEnabled)
                        <section x-show="tab === 'source'" @if ($tab !== 'source') x-cloak @endif class="flex flex-col gap-6 py-5">
                            @if ($file === null)
                                <p class="text-sm text-muted">이 페이지에는 편집할 수 있는 Blade 파일이 없습니다 (view: {{ $page->view ?? '없음' }}).</p>
                            @else
                                @if (count($editable) > 1)
                                    <form method="get" action="{{ route('admin.pages.edit', $page) }}" class="flex items-center gap-3">
                                        <input type="hidden" name="tab" value="source">
                                        <label for="page-file" class="text-[13px] text-sub">파일</label>
                                        <x-admin.select name="file" id="page-file" x-data @change="$el.form.submit()" class="font-mono !text-[13px]">
                                            @foreach ($editable as $path)
                                                <option value="{{ $path }}" @selected($path === $file)>{{ $path }}</option>
                                            @endforeach
                                        </x-admin.select>
                                    </form>
                                @else
                                    <p class="font-mono text-[13px] text-sub">{{ $file }}</p>
                                @endif

                                <form method="post" action="{{ route('admin.pages.source.update', $page) }}" class="flex flex-col gap-4" data-guard @error('source') data-dirty @enderror>
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="file" value="{{ $file }}">
                                    <input type="hidden" name="hash" value="{{ $sourceHash }}">
                                    <textarea name="source" spellcheck="false" wrap="off" aria-label="Blade 소스" required
                                        class="page-code min-h-[560px] w-full resize-y rounded-lg border border-line-strong bg-surface px-5 py-[18px] font-mono text-[13px] leading-6 text-white focus:border-accent focus:outline-none">{{ old('source', $source) }}</textarea>
                                    @error('source')<p class="text-[13px] leading-5 text-danger">{{ $message }}</p>@enderror
                                    <div class="flex items-center justify-between gap-4">
                                        <p class="text-xs text-muted">저장 전 Blade 문법을 검사하고, 바뀌기 전 내용은 백업에 남습니다.</p>
                                        <button type="submit" class="h-11 rounded-lg bg-accent px-6 text-sm font-medium whitespace-nowrap text-white hover:brightness-110">소스 저장</button>
                                    </div>
                                </form>

                                <div class="flex flex-col gap-2">
                                    <p class="text-sm font-medium text-white">최근 백업</p>
                                    @forelse ($revisions as $revision)
                                        <div class="flex items-center gap-4 border-b border-line py-3 text-[13px]">
                                            <p class="min-w-0 flex-1 truncate font-mono text-sub">{{ $revision->created_at->format('Y.m.d H:i') }} · {{ $revision->user?->name ?? '—' }} · {{ number_format($revision->size / 1024, 1) }}KB</p>
                                            <form method="post" action="{{ route('admin.pages.source.restore', [$page, $revision]) }}"
                                                x-data @submit="if (! confirm('이 백업으로 되돌릴까요? 지금 내용도 백업에 남습니다.')) $event.preventDefault()">
                                                @csrf
                                                <button type="submit" class="whitespace-nowrap text-sub hover:text-white">되돌리기</button>
                                            </form>
                                        </div>
                                    @empty
                                        <p class="text-[13px] text-muted">아직 백업이 없습니다.</p>
                                    @endforelse
                                </div>
                            @endif
                        </section>
                    @endif
                </div>

                {{-- 오른쪽 Page 패널 --}}
                <aside class="flex w-full shrink-0 flex-col gap-7 border-line lg:w-[520px] lg:self-stretch lg:border-l lg:pl-10">
                    <div class="flex items-baseline gap-2.5 whitespace-nowrap">
                        <p class="font-display text-[28px] font-semibold text-white">Page</p>
                        <p class="font-serif text-base text-muted italic">Details &amp; blocks.</p>
                    </div>

                    <dl class="flex flex-col">
                        @php
                            $info = [
                                ['주소', $page->path, true],
                                ['파일', $isBlade ? (($editable[0] ?? $page->view ?? '—').(count($editable) > 1 ? ' 외 '.(count($editable) - 1).'개' : '')) : 'DB 에 저장 (HTML·CSS·JS)', $isBlade],
                                ['종류', $isBlade ? '기존 Blade 페이지' : '만든 페이지', false],
                                ['최종 수정', $page->updated_at->format('Y.m.d H:i').($page->editor ? ' · '.$page->editor->name : ''), false],
                            ];
                            if ($isBlade) {
                                $info[] = ['소스 백업', $backupCount > 0 ? $backupCount.'개 · 최근 '.$lastBackup->format('m.d H:i') : '없음', false];
                            }
                        @endphp
                        @foreach ($info as [$term, $detail, $mono])
                            <div class="flex gap-4 border-b border-line py-3">
                                <dt class="w-24 shrink-0 text-[13px] text-muted">{{ $term }}</dt>
                                <dd @class(['min-w-0 flex-1 truncate text-sm text-white', 'font-mono' => $mono]) title="{{ $detail }}">{{ $detail }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="flex flex-col gap-2.5">
                        <div class="flex items-start justify-between text-white">
                            <p class="text-sm font-medium">CSS 블록</p>
                            <button type="button" class="text-[13px] whitespace-nowrap hover:underline" @click="show('css')">CSS 탭에서 편집 →</button>
                        </div>
                        <div class="flex flex-col gap-1.5 overflow-hidden rounded-lg border border-line bg-surface px-5 py-[18px] font-mono">
                            @forelse (array_slice($cssLines, 0, 8) as $index => $line)
                                @php
                                    $trimmed = trim($line);
                                    $tone = str_ends_with($trimmed, '{') || $trimmed === '}' || str_starts_with($trimmed, '@') ? 'text-white'
                                        : (stripos($trimmed, '#8b5cff') !== false ? 'text-accent' : 'text-sub');
                                @endphp
                                <div class="flex gap-4">
                                    <span class="shrink-0 text-xs text-line-strong">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="min-w-0 flex-1 truncate text-[13px] whitespace-pre {{ $tone }}">{{ $line }}</span>
                                </div>
                            @empty
                                <p class="text-[13px] text-muted">아직 CSS 가 없습니다.</p>
                            @endforelse
                            @if (count($cssLines) > 8)
                                <p class="pl-8 text-xs text-muted">… 외 {{ count($cssLines) - 8 }}줄</p>
                            @endif
                        </div>
                    </div>

                    <p class="rounded-lg bg-danger/8 px-4 py-3 text-[13px] leading-5 text-[#ff9a9a]">
                        @if ($sourceEnabled)
                            소스 탭은 Blade 파일을 직접 수정합니다. 저장 전 문법 검사 후 자동 백업됩니다.
                        @elseif ($isBlade)
                            소스 직접 편집은 꺼져 있습니다. 문구·CSS·JS 만 고칠 수 있습니다.
                        @else
                            HTML·CSS·JS 는 입력한 그대로 사이트에 출력됩니다. 신뢰할 수 있는 코드만 넣어 주세요.
                        @endif
                    </p>
                </aside>
            </div>
        </div>
    </div>
@endsection
