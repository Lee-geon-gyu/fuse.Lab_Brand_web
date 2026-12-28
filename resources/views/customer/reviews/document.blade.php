{{--
    A 문서 확인 (Figma 333:16028, STEP 01 은 동의 및 서명 333:16344)
    왼쪽 Contents · 가운데 흰 종이 문서 + 문단 옆 번호 핀 · 오른쪽 Feedback
--}}
@extends('layouts.review')

@section('title', $project->title.' · '.$review->title.' '.$review->version)

@section('content')
    <div x-data="reviewWorkspace(@js($config))" @scroll.window.passive="spy()" @resize.window.debounce.150ms="layoutPins()"
        @class(['flex min-h-0 flex-1 flex-col', 'rv-readonly' => ! $open])>
        <x-customer.review-bar :project="$project->title" :back-url="route('customer.home', ['project' => $project->id])" :step="sprintf('STEP %02d', $review->step_no->value)" :step-name="$review->step_no->label()">
            <x-slot:center>
                @foreach ($tabs as $tab)
                    <a href="{{ route('customer.reviews.show', [$project, $tab]) }}" @class([
                        'shrink-0 transition hover:text-white',
                        'text-white underline decoration-from-font underline-offset-[5px]' => $tab->id === $review->id,
                        'text-muted' => $tab->id !== $review->id,
                    ]) @if ($tab->id === $review->id) aria-current="page" @endif>{{ $tab->title }} {{ $tab->version }}</a>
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
            {{-- Contents --}}
            <nav class="rv-scroll shrink-0 border-line px-4 py-4 lg:w-[300px] lg:overflow-y-auto lg:border-r lg:py-9 lg:pr-8 lg:pl-10" aria-label="Contents">
                <div class="flex items-baseline gap-3 pb-6 whitespace-nowrap max-lg:hidden">
                    <h2 class="font-display text-2xl leading-normal font-semibold tracking-[-0.48px]">Contents</h2>
                    <p class="font-display text-sm text-sub">{{ $pages->count() }} pages</p>
                </div>
                <ol class="flex gap-2 overflow-x-auto lg:block">
                    @foreach ($pages as $page)
                        <li class="max-lg:shrink-0">
                            <button type="button" @click="goto({{ $page->id }})"
                                class="flex w-full items-center gap-3.5 text-left transition lg:border-t lg:border-line lg:py-3.5 max-lg:rounded-full max-lg:border max-lg:border-line max-lg:px-3.5 max-lg:py-1.5"
                                :class="spyId === {{ $page->id }} ? 'text-white max-lg:border-line-strong' : 'text-sub hover:text-white'"
                                :aria-current="spyId === {{ $page->id }} ? 'true' : null">
                                <span class="font-mono text-xs" :class="spyId === {{ $page->id }} ? 'text-white' : 'text-muted'">{{ sprintf('%02d', $loop->iteration) }}</span>
                                <span class="min-w-0 flex-1 truncate text-[15px] leading-normal font-medium tracking-[-0.3px] max-lg:flex-none" title="{{ $page->title }}">{{ $page->title }}</span>
                                <span x-show="countFor({{ $page->id }}) > 0" x-cloak class="text-xs tracking-[-0.24px] whitespace-nowrap text-muted">의견 <span x-text="countFor({{ $page->id }})"></span></span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </nav>

            {{-- 문서 --}}
            <section class="rv-scroll @container min-w-0 flex-1 bg-[#0b0b0b] px-4 py-6 lg:overflow-y-auto lg:pt-10 lg:pb-16" x-ref="scroller" @scroll.passive="spy()" aria-label="문서">
                <div class="relative mx-auto w-full max-w-[860px]" x-ref="paperWrap">
                    <article x-ref="paper" @mouseup="docPointer($event)"
                        class="bg-[#fafafa] px-5 py-8 pr-12 @[960px]:px-[72px] @[960px]:py-16">
                        <p class="pb-5 text-xs leading-normal tracking-[-0.12px] text-[#9a9a9a]">{{ $project->title }} {{ $review->title }} · {{ $review->version }}</p>
                        <div class="rv-doc">
                            @forelse ($pages as $page)
                                <section id="rv-page-{{ $page->id }}" data-rv-page="{{ $page->id }}" class="scroll-mt-4">
                                    {{-- 관리자가 입력한 문서 HTML --}}
                                    {!! $page->content !!}
                                </section>
                            @empty
                                <p>아직 등록된 문서 내용이 없습니다.</p>
                            @endforelse
                        </div>

                        @if ($canSign && ($open || $signUrl))
                            <div class="mt-12 border-t border-[#111] pt-5">
                                <p class="text-sm font-bold tracking-[-0.28px] text-[#111]">동의 및 서명</p>
                                @if ($signUrl)
                                    <img src="{{ $signUrl }}" alt="고객 서명" class="mt-3 h-24 max-w-full object-contain object-left">
                                    <p class="mt-2 text-xs text-[#9a9a9a]">{{ $project->customer?->name }} · {{ $review->decided_at?->format('Y.m.d H:i') }}</p>
                                @elseif ($open)
                                    <p class="mt-2 text-sm leading-[1.6] tracking-[-0.28px] text-[#9a9a9a]">{{ slot('customer.review.sign.empty', "위 내용을 모두 확인한 뒤 오른쪽 아래 '동의 및 서명' 버튼으로 서명해 주세요.") }}</p>
                                @endif
                            </div>
                        @endif
                    </article>

                    {{-- 문단 옆 번호 핀 --}}
                    <template x-for="p in docPins" :key="p.key">
                        <button type="button" data-pin @click="p.id && pick(p.id)" :style="{ top: p.top + 'px' }" :aria-label="'의견 ' + p.no + ' 보기'"
                            class="absolute right-1 z-10 transition-[top] duration-150 @[960px]:-right-11">
                            <x-customer.pin bind="p.no" active-bind="p.composing || activeId === p.id" />
                        </button>
                    </template>

                    {{-- 선택한 문장에 의견 달기 --}}
                    <template x-if="selectionTip">
                        <button type="button" data-tip @mousedown.prevent @click="beginDoc(selectionTip)" :style="{ top: selectionTip.top + 'px', left: selectionTip.left + 'px' }"
                            class="absolute z-20 rounded-lg bg-[#5b18f1] px-3 py-2 text-[13px] font-medium tracking-[-0.26px] text-white shadow-[0px_8px_20px_rgba(0,0,0,0.4)] transition hover:bg-[#6a2cf6]">
                            의견 남기기
                        </button>
                    </template>

                    <template x-if="composer">
                        <div data-composer :style="{ top: docComposerTop + 'px' }" class="absolute right-1 z-20 w-80 max-w-[calc(100%-8px)] @[960px]:-right-11">
                            @include('customer.reviews.partials.composer')
                        </div>
                    </template>
                </div>
            </section>

            @php($nextLabel = $next ? sprintf('STEP %02d %s', $next->value, $next->label()) : '다음 단계')
            @include('customer.reviews.partials.feedback-panel', [
                'review' => $review,
                'hint' => slot('customer.review.document.hint', '확인이 필요한 문장이나 항목을 선택해 의견을 남겨주세요.'),
                'note' => ($canSign
                    ? slot('customer.review.document.sign_prefix', '동의 및 서명하면')
                    : slot('customer.review.document.note_prefix', '확인 완료하면')).' '.$nextLabel.' '.slot('customer.review.document.note_suffix', '작업이 시작됩니다.'),
                'approveLabel' => $canSign ? '동의 및 서명' : '확인 완료',
                'canSign' => $canSign,
            ])
        </div>

        @include('customer.reviews.partials.confirm-modal', ['approveTitle' => '확인을 완료할까요?', 'approveAction' => '확인 완료'])

        @if ($canSign && $open)
            <div x-show="signOpen" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="rv-sign-title"
                class="fixed inset-0 z-50 flex overflow-y-auto bg-black/72 p-4" @keydown.escape.window="closeModal()" @click.self="closeModal()">
                <div class="m-auto w-full max-w-[600px] rounded-2xl border border-line bg-[#111] px-5 pt-8 pb-6 sm:px-10 sm:pt-10 sm:pb-8">
                    <h2 id="rv-sign-title" class="text-[26px] leading-normal font-bold tracking-[-0.78px]">{{ slot('customer.review.sign.title', '동의 및 서명') }}</h2>
                    <p class="pt-2.5 pb-6 text-[15px] leading-[1.6] tracking-[-0.3px] text-sub">{{ slot('customer.review.sign.desc', '견적·계약 내용을 확인했으며 이에 동의합니다. 아래 칸에 마우스나 손가락으로 서명해 주세요.') }}</p>
                    <div class="overflow-hidden rounded-[10px] border border-line-strong bg-[#fafafa]">
                        <canvas x-ref="pad" class="rv-pad block h-[200px] w-full cursor-crosshair"
                            @pointerdown="padStart($event)" @pointermove="padMove($event)" @pointerup="padEnd()" @pointercancel="padEnd()" @pointerleave="padEnd()"
                            aria-label="서명 입력 칸"></canvas>
                    </div>
                    <div class="flex items-center justify-between pt-2.5">
                        <p class="text-[13px] tracking-[-0.26px] text-muted">{{ $project->customer?->name }} · {{ now()->format('Y.m.d') }}</p>
                        <button type="button" class="text-[13px] tracking-[-0.26px] text-sub underline transition hover:text-white" @click="resetPad()">지우기</button>
                    </div>
                    <p x-show="error" x-cloak x-text="error" class="pt-4 text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
                    <div class="flex items-center justify-end gap-2.5 pt-6">
                        <x-customer.button variant="outline" @click="closeModal()">취소</x-customer.button>
                        <x-customer.button @click="sign()" x-bind:disabled="busy">동의 및 서명</x-customer.button>
                    </div>
                </div>
            </div>
        @endif
        @include('customer.reviews.partials.expired')
    </div>
@endsection
