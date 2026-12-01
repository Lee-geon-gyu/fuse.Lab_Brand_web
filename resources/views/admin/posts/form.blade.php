{{-- 게시글 작성·수정 (Figma 333:17261) --}}
@extends('layouts.admin')

@php
    $editing = $post->exists;
    $body = app(\App\Services\HtmlSanitizer::class)->clean(old('body', $post->body));
    $publishedAt = old('published_at', $post->published_at?->format('Y-m-d\TH:i'));
    $visible = old('visible', $post->status !== \App\Enums\PostStatus::Draft);
    $boardId = (int) old('board_id', $post->board_id);
@endphp

@section('title', $editing ? '글 수정' : '글쓰기')

@section('content')
    <div class="flex flex-col gap-10">
        <x-admin.page-header :crumb="'ADMIN / 03 · BOARD › '.($editing ? 'EDIT' : 'WRITE')" :title="$editing ? 'Edit post' : 'New post'" tagline="Write once, publish."
            :description="'게시판 › '.($editing ? '글 수정' : '글쓰기').' · 저장하면 노출 설정에 따라 사이트에 반영됩니다'" />

        @include('admin.posts._errors')

        <form id="post-form" method="post" enctype="multipart/form-data" x-data="postEditor()" x-on:submit="sync()"
            action="{{ $editing ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="flex flex-col gap-10">
            @csrf
            @if ($editing) @method('PUT') @endif
            <button type="submit" name="intent" value="save" class="hidden" tabindex="-1" aria-hidden="true"></button>

            <div class="flex flex-col gap-14 lg:flex-row lg:items-start">
                <div class="flex min-w-0 flex-1 flex-col gap-8">
                    <div class="flex flex-col gap-2">
                        <label for="post-title" class="ac-label">제목 <b>*</b></label>
                        <input id="post-title" name="title" value="{{ old('title', $post->title) }}" required maxlength="255" placeholder="제목을 입력하세요" class="ac-input">
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <p class="text-sm font-medium text-white">내용</p>
                        <div class="ac-editor">
                            <div class="ac-toolbar" role="toolbar" aria-label="서식">
                                <button type="button" x-on:click="cmd('bold')" title="굵게" class="font-bold">B</button>
                                <button type="button" x-on:click="cmd('italic')" title="기울임" class="italic">I</button>
                                <button type="button" x-on:click="cmd('underline')" title="밑줄" class="underline">U</button>
                                <button type="button" x-on:click="cmd('strikeThrough')" title="취소선" class="line-through">S</button>
                                <i></i>
                                <button type="button" x-on:click="block('h2')">H2</button>
                                <button type="button" x-on:click="block('h3')">H3</button>
                                <i></i>
                                <button type="button" x-on:click="block('blockquote')" title="인용">“ ”</button>
                                <button type="button" x-on:click="cmd('insertUnorderedList')" title="글머리 목록">• —</button>
                                <button type="button" x-on:click="cmd('insertOrderedList')" title="번호 목록">1. —</button>
                                <i></i>
                                <button type="button" x-on:click="link()">Link</button>
                                <button type="button" x-on:click="$refs.image.click()" :disabled="uploading" x-text="uploading ? '업로드 중…' : 'Image'">Image</button>
                                <i></i>
                                <button type="button" x-on:click="cmd('justifyLeft', null, true)" title="왼쪽 정렬">⟵</button>
                                <button type="button" x-on:click="cmd('justifyCenter', null, true)" title="가운데 정렬">⟷</button>
                                <button type="button" x-on:click="cmd('justifyRight', null, true)" title="오른쪽 정렬">⟶</button>
                            </div>
                            <div class="ac-area" contenteditable="true" role="textbox" aria-multiline="true" aria-label="내용" data-placeholder="내용을 입력하세요"
                                x-ref="area" x-on:input="sync()" x-on:paste="paste($event)">{!! $body !!}</div>
                            <textarea name="body" x-ref="input" class="hidden" tabindex="-1">{{ $body }}</textarea>
                            <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="hidden" x-ref="image" x-on:change="upload($event, {{ \Illuminate\Support\Js::from(route('admin.posts.image')) }})">
                        </div>
                    </div>

                    <div class="flex flex-col gap-3" x-data="fileDrop()">
                        <p class="text-sm font-medium text-white">파일첨부</p>
                        <label class="ac-drop" x-bind:data-over="over || null"
                            x-on:dragover.prevent="over = true" x-on:dragleave="over = false" x-on:drop.prevent="drop($event)">
                            <span>파일을 끌어다 놓거나 클릭 · 파일당 20MB 이하</span>
                            <input type="file" name="attachments[]" multiple class="sr-only" x-ref="file" x-on:change="refresh()">
                        </label>
                        <ul class="flex flex-col">
                            @foreach ($post->attachments ?? [] as $file)
                                <li x-data="{ removed: false }" class="flex items-center gap-4 border-b border-line py-3">
                                    <a href="{{ $file->url() }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate font-mono text-[13px] text-white hover:underline" :class="removed && 'line-through opacity-50'" title="{{ $file->original_name }}">{{ $file->original_name }}</a>
                                    <span class="shrink-0 font-mono text-xs text-muted">{{ \Illuminate\Support\Number::fileSize($file->size) }}</span>
                                    <input type="hidden" name="remove_attachments[]" value="{{ $file->id }}" :disabled="!removed">
                                    <button type="button" class="shrink-0 text-[13px] text-muted hover:text-danger" x-on:click="removed = !removed" x-text="removed ? '취소' : '삭제'">삭제</button>
                                </li>
                            @endforeach
                            <template x-for="f in files" :key="f.name + f.size">
                                <li class="flex items-center gap-4 border-b border-line py-3">
                                    <span class="min-w-0 flex-1 truncate font-mono text-[13px] text-white" x-text="f.name"></span>
                                    <span class="shrink-0 font-mono text-xs text-muted" x-text="size(f.size)"></span>
                                    <span class="shrink-0 text-[13px] text-accent">업로드 대기</span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>

                <aside class="flex w-full shrink-0 flex-col gap-7 border-line lg:w-[440px] lg:self-stretch lg:border-l lg:pl-10">
                    <div class="flex items-baseline gap-2.5">
                        <h2 class="font-display text-[28px] font-semibold text-white">Settings</h2>
                        <p class="font-serif text-base text-muted italic">Publish options.</p>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <p class="text-[13px] text-muted">노출 여부</p>
                        <div class="flex items-center gap-3">
                            <x-admin.toggle name="visible" :checked="(bool) $visible" />
                            <span class="text-sm text-white">노출</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <label for="post-board" class="text-[13px] text-muted">게시판</label>
                        <div><x-admin.select name="board_id" id="post-board" required>
                            @foreach ($boards as $b)
                                <option value="{{ $b->id }}" @selected($boardId === $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </x-admin.select></div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="post-subtitle" class="text-sm font-medium text-white">상단 문구</label>
                        <input id="post-subtitle" name="subtitle" value="{{ old('subtitle', $post->subtitle) }}" maxlength="255" placeholder="Brand Website · 2026" class="ac-input ac-input--sm">
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <label for="post-portfolio" class="text-[13px] text-muted">연결 포트폴리오</label>
                        <div><x-admin.select name="portfolio_id" id="post-portfolio">
                            <option value="" class="bg-black">연결 안 함</option>
                            @foreach ($portfolios as $item)
                                <option value="{{ $item->id }}" @selected((int) old('portfolio_id', $post->portfolio_id) === $item->id) class="bg-black">{{ $item->title }}</option>
                            @endforeach
                        </x-admin.select></div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="post-published-at" class="text-[13px] text-muted">게시 일시</label>
                        <input id="post-published-at" type="datetime-local" name="published_at" value="{{ $publishedAt }}" class="ac-input ac-input--sm !font-mono">
                        <p class="ac-hint">비우면 저장 시각. 미래 시각이면 그때부터 노출되는 예약 게시</p>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <p class="text-[13px] text-muted">상단 고정</p>
                        <div class="flex items-center gap-3">
                            <x-admin.toggle name="is_pinned" :checked="(bool) old('is_pinned', $post->is_pinned)" />
                            <span class="text-sm text-white">목록 맨 위에 고정</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <p class="text-[13px] text-muted">배경 이미지</p>
                        @include('admin.portfolios._image-slot', [
                            'field' => 'cover', 'removeField' => 'remove_cover', 'preview' => 'h-[200px] w-full',
                            'url' => $post->cover_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_path) : null,
                            'name' => $post->cover_path ? basename($post->cover_path) : '',
                        ])
                    </div>
                </aside>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line-strong pt-6">
                <div>
                    @if ($editing)
                        <button type="submit" form="post-delete" class="text-sm text-danger hover:underline" x-on:click="confirm('이 글을 삭제할까요?') || $event.preventDefault()">삭제</button>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.posts.index', $boardId && ($key = $boards->firstWhere('id', $boardId)?->key) ? ['board' => $key] : []) }}" class="px-2 text-sm text-sub hover:text-white">취소</a>
                    <button type="submit" name="intent" value="draft" class="ac-btn ac-btn--outline">임시저장</button>
                    <button type="submit" name="intent" value="save" class="ac-btn">저장</button>
                </div>
            </div>
        </form>

        @if ($editing)
            <form id="post-delete" method="post" action="{{ route('admin.posts.destroy', $post) }}" class="hidden">@csrf @method('DELETE')</form>
        @endif
    </div>
@endsection
