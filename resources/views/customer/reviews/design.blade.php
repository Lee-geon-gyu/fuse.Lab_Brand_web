{{--
    B 화면 리뷰 (Figma 333:15954 핀 작성 · 333:15987 수정 요청 확인)
    가운데 화면 이미지를 눌러 그 위치(%)에 핀 + 의견 · 오른쪽 Feedback
--}}
@extends('layouts.review')

@section('title', $project->title.' · '.$review->title.' '.$review->version)

@section('content')
    @php($pages = $review->pages->values())
    <div x-data="reviewWorkspace(@js($config))" @class(['flex min-h-0 flex-1 flex-col', 'rv-readonly' => ! $open])>
        <x-customer.review-bar :project="$project->title" :back-url="route('customer.home', ['project' => $project->id])" :step="sprintf('STEP %02d', $review->step_no->value)" :step-name="$review->step_no->label()">
            <x-slot:center>
                @foreach ($pages as $page)
                    <button type="button" @click="setPage({{ $page->id }})" class="shrink-0 transition hover:text-white"
                        :class="pageId === {{ $page->id }} ? 'text-white underline decoration-from-font underline-offset-[5px]' : 'text-muted'"
                        :aria-current="pageId === {{ $page->id }} ? 'page' : null">{{ $page->title }}</button>
                @endforeach
            </x-slot:center>
            <x-slot:right>
                @include('customer.reviews.partials.version-select', ['review' => $review, 'versions' => $versions, 'project' => $project])
                @if ($previous)
                    <a href="{{ route('customer.reviews.show', [$project, $previous]) }}" class="text-sm tracking-[-0.28px] whitespace-nowrap text-sub underline transition hover:text-white max-sm:hidden">{{ $previous->version }}과 비교</a>
                @endif
            </x-slot:right>
        </x-customer.review-bar>

        <div class="flex min-h-0 flex-1 max-lg:flex-col">
            <section class="rv-scroll flex min-w-0 flex-1 flex-col items-center justify-center gap-4 bg-[#0b0b0b] px-4 py-8 lg:overflow-y-auto lg:px-10" aria-label="화면">
                @forelse ($pages as $page)
                    <div x-show="pageId === {{ $page->id }}" @if (! $loop->first) x-cloak @endif class="w-full max-w-[1200px]">
                        @if ($page->image_path)
                            <div class="rv-shot relative" data-page="{{ $page->id }}" @click="shotPointer($event)">
                                <img src="{{ Storage::disk('public')->url($page->image_path) }}" alt="{{ $page->title }} 화면" class="block aspect-[1200/703] w-full object-cover select-none" draggable="false">
                                <template x-for="p in shotPinsFor({{ $page->id }})" :key="p.key">
                                    <button type="button" data-pin @click.stop="p.id && pick(p.id)" :style="{ left: p.x + '%', top: p.y + '%' }" :aria-label="'의견 ' + p.no + ' 보기'"
                                        class="absolute z-10 -translate-x-1/2 -translate-y-1/2 cursor-pointer">
                                        <x-customer.pin bind="p.no" active-bind="p.composing || activeId === p.id" />
                                    </button>
                                </template>
                                <template x-if="composer && composer.pageId === {{ $page->id }}">
                                    <div data-composer :style="composerStyle()" class="absolute z-20 cursor-auto">
                                        @include('customer.reviews.partials.composer')
                                    </div>
                                </template>
                            </div>
                        @else
                            <div class="flex aspect-[1200/703] w-full items-center justify-center border border-dashed border-line-strong text-sm tracking-[-0.28px] text-muted">이 화면의 이미지가 아직 등록되지 않았습니다.</div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">아직 등록된 시안 화면이 없습니다.</p>
                @endforelse

                <p class="text-[13px] leading-normal tracking-[-0.26px] text-muted">
                    @if ($open)
                        {{ slot('customer.review.design.caption', '화면을 클릭하면 그 위치에 의견을 남길 수 있습니다.') }}
                    @else
                        {{ slot('customer.review.design.closed', '응답을 마친 시안입니다. 남긴 의견은 번호 핀으로 볼 수 있습니다.') }}
                    @endif
                </p>
            </section>

            @include('customer.reviews.partials.feedback-panel', [
                'review' => $review,
                'hint' => slot('customer.review.design.hint', '수정이 필요한 위치를 클릭해 의견을 남겨주세요.'),
                'note' => slot('customer.review.design.note', '보낸 의견은 담당자가 확인한 뒤 반영 일정과 함께 답변드립니다.'),
                'approveLabel' => '이대로 승인',
            ])
        </div>

        @include('customer.reviews.partials.confirm-modal')
        @include('customer.reviews.partials.expired')
    </div>
@endsection
