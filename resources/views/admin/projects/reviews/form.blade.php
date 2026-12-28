@extends('layouts.admin')

@php
    use App\Enums\CommentStatus;
    use App\Enums\ProjectStep;
    use App\Enums\ReviewKind;
    use App\Enums\ReviewStatus;

    $editing = $review->exists;
    $kind = old('kind', $review->kind?->value ?? 'document');

    // 단계를 바꾸면 그 단계의 확인 종류를 제안
    $stepKinds = collect(ProjectStep::cases())->filter(fn ($s) => $s->reviewKind())->mapWithKeys(fn ($s) => [$s->value => $s->reviewKind()->value]);

    $savedPages = $editing ? $review->pages->keyBy('id') : collect();
    $pageRows = old('pages') !== null
        ? collect(old('pages'))->map(fn ($row) => [
            'id' => $row['id'] ?? '',
            'title' => $row['title'] ?? '',
            'content' => $row['content'] ?? '',
            'image_url' => ($saved = $savedPages->get((int) ($row['id'] ?? 0)))?->image_path ? Storage::disk('public')->url($saved->image_path) : '',
            'preview' => '',
        ])
        : $savedPages->map(fn ($page) => [
            'id' => $page->id,
            'title' => $page->title,
            'content' => $page->content ?? '',
            'image_url' => $page->image_path ? Storage::disk('public')->url($page->image_path) : '',
            'preview' => '',
        ]);

    $checkedAt = $editing ? $review->checklistItems->keyBy('id') : collect();
    $itemRows = old('checklist') !== null
        ? collect(old('checklist'))->map(fn ($row) => ['id' => $row['id'] ?? '', 'label' => $row['label'] ?? '', 'checked' => (bool) $checkedAt->get((int) ($row['id'] ?? 0))?->checked_at])
        : $checkedAt->map(fn ($item) => ['id' => $item->id, 'label' => $item->label, 'checked' => (bool) $item->checked_at]);

    $unresolved = $editing ? $review->comments->where('status', CommentStatus::Sent)->count() : 0;
@endphp

@section('title', $editing ? '확인 요청 편집' : '새 확인 요청')

@section('content')
    <x-admin.page-header
        :crumb="'ADMIN / 06 · PROJECTS › REVIEW › '.($editing ? 'EDIT' : 'NEW')"
        :title="$editing ? 'Review' : 'New review'"
        :tagline="$project->title"
        :description="$project->customer->name.' 님에게 보내는 확인 요청'.($editing ? ' · '.$review->kind->label() : '')">
        <a href="{{ route('admin.projects.show', [$project, 'tab' => 'reviews']) }}" class="pj-btn pj-btn-ghost">목록</a>
    </x-admin.page-header>

    @if ($errors->any())
        <ul class="mt-6 border border-danger/60 px-4 py-3 text-sm text-danger" role="alert">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <form method="post" enctype="multipart/form-data" class="mt-10 flex flex-col gap-10" data-guard @if ($errors->any()) data-dirty @endif
        action="{{ $editing ? route('admin.projects.reviews.update', [$project, $review]) : route('admin.projects.reviews.store', $project) }}"
        x-data="reviewForm({{ Js::from(['kind' => $kind, 'stepKinds' => $stepKinds, 'pages' => $pageRows->values(), 'checklist' => $itemRows->values(), 'editable' => ! $editing]) }})">
        @csrf
        @if ($editing)
            @method('put')
        @endif

        <div class="grid gap-x-10 gap-y-7 sm:grid-cols-2 lg:grid-cols-[160px_1fr_1.4fr_100px_170px]">
            <div>
                <span class="pj-label">종류</span>
                @if ($editing)
                    <p class="mt-3"><span class="pj-chip">{{ $review->kind->label() }}</span></p>
                @else
                    <x-admin.select name="kind" x-model="kind">
                        @foreach (ReviewKind::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }}</option>
                        @endforeach
                    </x-admin.select>
                @endif
            </div>
            <div>
                <span class="pj-label">단계</span>
                <x-admin.select name="step_no" @change="stepChanged($event)">
                    @foreach (ProjectStep::cases() as $step)
                        <option value="{{ $step->value }}" @selected((int) old('step_no', $review->step_no?->value) === $step->value)>{{ sprintf('%02d', $step->value) }} {{ $step->label() }}</option>
                    @endforeach
                </x-admin.select>
            </div>
            <div>
                <label class="pj-label" for="title">제목<span class="pj-req">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $review->title) }}" required maxlength="255" placeholder="기획서 v1 확인" class="pj-input">
            </div>
            <div>
                <label class="pj-label" for="version">버전<span class="pj-req">*</span></label>
                <input id="version" type="text" name="version" value="{{ old('version', $review->version) }}" required maxlength="20" class="pj-input font-mono">
            </div>
            <div>
                <label class="pj-label" for="due_on">확인 기한</label>
                <input id="due_on" type="date" name="due_on" value="{{ old('due_on', $review->due_on?->format('Y-m-d')) }}" class="pj-input">
            </div>
        </div>

        {{-- 문서 장 / 시안 화면 --}}
        <fieldset x-show="kind !== 'final'" :disabled="kind === 'final'" class="flex flex-col gap-6 border-t border-line pt-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="pj-section-title"><span x-text="kind === 'design' ? 'Screens' : 'Chapters'"></span><em x-text="kind === 'design' ? '화면마다 의견을 받습니다.' : '목차 순서대로 보입니다.'"></em></h2>
                <button type="button" class="pj-btn pj-btn-ghost pj-btn-sm" @click="addPage()" data-touch x-text="kind === 'design' ? '+ 화면 추가' : '+ 장 추가'"></button>
            </div>

            <p x-show="pages.length === 0" class="py-8 text-center text-sm text-muted">추가한 항목이 없습니다.</p>

            <template x-for="(page, index) in pages" :key="page.key">
                <div class="pj-panel flex flex-col gap-5">
                    <div class="flex items-center justify-between gap-4">
                        <span class="font-mono text-[11px] text-muted" x-text="String(index + 1).padStart(2, '0')"></span>
                        <div class="flex items-center gap-4">
                            <button type="button" class="pj-link" @click="movePage(index, -1)" data-touch :disabled="index === 0" aria-label="위로">↑</button>
                            <button type="button" class="pj-link" @click="movePage(index, 1)" data-touch :disabled="index === pages.length - 1" aria-label="아래로">↓</button>
                            <button type="button" class="pj-link-danger" @click="removePage(index)" data-touch>삭제</button>
                        </div>
                    </div>
                    <input type="hidden" :name="`pages[${index}][id]`" :value="page.id">
                    <div>
                        <label class="pj-label">제목<span class="pj-req">*</span></label>
                        <input type="text" :name="`pages[${index}][title]`" x-model="page.title" maxlength="255" required class="pj-input">
                    </div>

                    <div x-show="kind === 'document'" class="min-w-0">
                        <label class="pj-label mb-2">내용 (HTML)</label>
                        <textarea :name="`pages[${index}][content]`" x-model="page.content" rows="8" class="pj-textarea font-mono text-[13px]" placeholder="<h2>제목</h2><p>본문…</p>"></textarea>
                        <span class="pj-hint">고객 화면에 그대로 표시됩니다. 신뢰할 수 있는 HTML 만 넣으세요.</span>
                    </div>

                    <div x-show="kind === 'design'" class="flex flex-col gap-3">
                        <span class="pj-label">화면 이미지<span class="pj-req">*</span></span>
                        <template x-if="page.preview || page.image_url">
                            <img :src="page.preview || page.image_url" alt="" class="pj-shot">
                        </template>
                        <input type="file" :name="`pages[${index}][image]`" accept="image/png,image/jpeg,image/webp,image/gif" @change="pickImage($event, page)"
                            class="block w-full text-sm text-sub file:mr-4 file:cursor-pointer file:rounded-lg file:border file:border-line-strong file:bg-transparent file:px-4 file:py-2 file:text-[13px] file:text-white">
                        <label x-show="page.image_url && !page.preview" class="flex items-center gap-2 text-[13px] text-sub">
                            <input type="checkbox" :name="`pages[${index}][remove_image]`" value="1" class="ac-check"> 이미지 지우기
                        </label>
                        <span class="pj-hint !mt-0">JPG · PNG · WEBP · GIF, 10MB 이하</span>
                    </div>
                </div>
            </template>
        </fieldset>

        {{-- 최종 검수 체크리스트 --}}
        <fieldset x-show="kind === 'final'" x-cloak :disabled="kind !== 'final'" class="flex flex-col gap-6 border-t border-line pt-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="pj-section-title">Checklist<em>고객이 하나씩 확인합니다.</em></h2>
                <button type="button" class="pj-btn pj-btn-ghost pj-btn-sm" @click="addItem()" data-touch>+ 항목 추가</button>
            </div>
            <p x-show="checklist.length === 0" class="py-8 text-center text-sm text-muted">추가한 항목이 없습니다.</p>
            <ul class="flex flex-col gap-4">
                <template x-for="(item, index) in checklist" :key="item.key">
                    <li class="flex items-center gap-4">
                        <span class="w-6 shrink-0 font-mono text-[11px] text-muted" x-text="String(index + 1).padStart(2, '0')"></span>
                        <input type="hidden" :name="`checklist[${index}][id]`" :value="item.id">
                        <input type="text" :name="`checklist[${index}][label]`" x-model="item.label" maxlength="255" required placeholder="모바일에서 메뉴가 정상 동작한다" class="pj-input">
                        <span x-show="item.checked" class="shrink-0 text-xs text-accent">확인됨</span>
                        <button type="button" class="pj-link-danger shrink-0" @click="removeItem(index)" data-touch>삭제</button>
                    </li>
                </template>
            </ul>
        </fieldset>

        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                @if ($editing)
                    <button type="submit" form="review-delete" class="ac-btn ac-btn--danger" onclick="return confirm('확인 요청과 고객 의견이 모두 삭제됩니다. 삭제할까요?')">삭제</button>
                    @if ($review->status !== ReviewStatus::Pending)
                        <label class="flex items-center gap-2 text-[13px] text-sub"><input type="checkbox" name="reopen" value="1" class="ac-check" @checked(old('reopen'))> 저장 후 고객에게 다시 확인 요청 (메일 발송)</label>
                    @endif
                @else
                    <p class="text-[13px] text-muted">만들면 고객에게 확인 요청 메일이 발송됩니다 (고객이 이메일 알림을 켠 경우).</p>
                @endif
            </div>
            <div class="flex gap-3">
                <a href="{{ route('admin.projects.show', [$project, 'tab' => 'reviews']) }}" class="pj-btn pj-btn-ghost">취소</a>
                <button type="submit" class="pj-btn pj-btn-primary">{{ $editing ? '저장' : '확인 요청 보내기' }}</button>
            </div>
        </div>
    </form>

    @if ($editing)
        <form id="review-delete" method="post" action="{{ route('admin.projects.reviews.destroy', [$project, $review]) }}">
            @csrf
            @method('delete')
        </form>

        {{-- 고객 응답 --}}
        <section class="mt-14 border-t border-line pt-10" aria-labelledby="response-title">
            <h2 id="response-title" class="pj-section-title">Response<em>What the client said.</em></h2>

            <dl class="pj-dl mt-6 max-w-[720px]">
                <div>
                    <dt>결정 상태</dt>
                    <dd><x-admin.status :tone="match ($review->status) { ReviewStatus::Pending => 'white', ReviewStatus::ChangesRequested => 'danger', default => 'muted' }">{{ $review->status->label() }}</x-admin.status></dd>
                </div>
                <div><dt>결정 일시</dt><dd class="font-mono text-xs">{{ $review->decided_at?->format('Y.m.d H:i') ?? '—' }}</dd></div>
                <div><dt>결정한 사람</dt><dd>{{ $decider?->name ?? '—' }}</dd></div>
                <div><dt>전체 의견</dt><dd class="whitespace-pre-line">{{ $review->overall_comment ?: '—' }}</dd></div>
            </dl>

            @if ($hasSignature)
                <div class="mt-6">
                    <p class="pj-label">서명</p>
                    <a href="{{ route('admin.projects.reviews.signature', [$project, $review]) }}" target="_blank" rel="noopener" class="mt-3 inline-block bg-white p-3">
                        <img src="{{ route('admin.projects.reviews.signature', [$project, $review]) }}" alt="고객 서명" class="max-h-32 w-auto">
                    </a>
                </div>
            @endif

            <div id="comments" class="mt-12 scroll-mt-10">
                <h3 class="text-[15px] font-medium text-white">고객 의견 <span class="ml-1 font-mono text-xs text-muted">{{ $review->comments->count() }} · 미처리 {{ $unresolved }}</span></h3>

                <ul class="mt-4 border-t border-line">
                    @forelse ($review->comments as $comment)
                        @php $resolved = $comment->status === CommentStatus::Resolved; @endphp
                        <li class="flex flex-col gap-4 border-b border-line py-5 sm:flex-row sm:items-start sm:justify-between sm:gap-8">
                            <div class="flex min-w-0 gap-4">
                                <span class="pj-pin" @if ($resolved) data-resolved @endif>{{ $loop->iteration }}</span>
                                <div class="min-w-0">
                                    <p class="font-mono text-[11px] text-muted">
                                        {{ $comment->page?->title ?? '전체' }}@if ($comment->pos_x !== null) · {{ round($comment->pos_x) }}%, {{ round($comment->pos_y) }}%@endif · {{ $comment->user?->name ?? '고객' }} · {{ $comment->created_at->format('Y.m.d H:i') }}
                                    </p>
                                    <p class="mt-2 text-sm leading-7 whitespace-pre-line {{ $resolved ? 'text-muted line-through' : 'text-white' }}">{{ $comment->body }}</p>
                                </div>
                            </div>
                            <form method="post" action="{{ route('admin.projects.reviews.comments.update', [$project, $review, $comment]) }}" class="flex shrink-0 items-center gap-4">
                                @csrf
                                @method('put')
                                <x-admin.status :tone="$resolved ? 'muted' : 'accent'">{{ $comment->status->label() }}</x-admin.status>
                                @if ($resolved)
                                    <input type="hidden" name="status" value="{{ CommentStatus::Sent->value }}">
                                    <button type="submit" class="pj-link">되돌리기</button>
                                @else
                                    <input type="hidden" name="status" value="{{ CommentStatus::Resolved->value }}">
                                    <button type="submit" class="pj-btn pj-btn-ghost pj-btn-sm">반영 완료</button>
                                @endif
                            </form>
                        </li>
                    @empty
                        <li class="border-b border-line py-12 text-center text-sm text-muted">고객이 남긴 의견이 없습니다.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    @endif
@endsection
