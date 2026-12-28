{{--
    C 최종 검수 (Figma 333:16130)
    상단 PC/Tablet/Mobile 전환 · 가운데 브라우저 프레임(staging iframe) · 오른쪽 체크리스트·오류 신고·최종 승인
--}}
@extends('layouts.review')

@section('title', $project->title.' · 최종 검수')

@section('content')
    <div x-data="finalCheck(@js($config))" @class(['flex min-h-0 flex-1 flex-col', 'rv-readonly' => ! $open])
        x-init="$watch('device', (value) => { if (! issueOpen) form.device = value })">
        <x-customer.review-bar :project="$project->title" :back-url="route('customer.home', ['project' => $project->id])" :step="sprintf('STEP %02d', $review->step_no->value)" :step-name="$review->step_no->label()">
            <x-slot:center>
                @foreach ($devices as $device)
                    <button type="button" @click="device = '{{ $device->value }}'" class="shrink-0 transition hover:text-white"
                        :class="device === '{{ $device->value }}' ? 'text-white underline decoration-from-font underline-offset-[5px]' : 'text-muted'"
                        :aria-pressed="device === '{{ $device->value }}'">{{ $device->tabLabel() }}</button>
                @endforeach
            </x-slot:center>
            <x-slot:right>
                @if ($sources->isNotEmpty())
                    <div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                        <button type="button" @click="menu = !menu" :aria-expanded="menu"
                            class="flex items-center gap-2.5 rounded-lg border border-line py-2 pr-3 pl-3.5 transition hover:border-line-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
                            <span class="font-mono text-[13px] font-medium whitespace-nowrap text-white" x-text="source.label"></span>
                            <span class="font-mono text-[13px] whitespace-nowrap text-muted" x-text="source.date"></span>
                            <img src="{{ asset('images/reviews/chevron.svg') }}" alt="" width="14" height="14" class="size-3.5">
                        </button>
                        <ul x-show="menu" x-cloak x-transition.opacity class="absolute top-full right-0 z-30 mt-2 min-w-44 overflow-hidden rounded-lg border border-line bg-surface-2 py-1 shadow-[0px_12px_32px_rgba(0,0,0,0.6)]">
                            <template x-for="(item, index) in sources" :key="item.key">
                                <li>
                                    <button type="button" @click="sourceIndex = index; menu = false"
                                        class="flex w-full items-center justify-between gap-6 px-3.5 py-2 font-mono text-[13px] transition hover:bg-white/5"
                                        :class="index === sourceIndex ? 'text-white' : 'text-sub'">
                                        <span x-text="item.label"></span>
                                        <span class="text-muted" x-text="item.date"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                @endif
            </x-slot:right>
        </x-customer.review-bar>

        <div class="flex min-h-0 flex-1 max-lg:flex-col">
            {{-- 브라우저 프레임 --}}
            <section class="rv-scroll flex min-w-0 flex-1 flex-col items-center justify-center gap-4 bg-[#0b0b0b] px-4 py-8 lg:overflow-y-auto lg:px-10" aria-label="미리보기">
                <div class="w-full overflow-hidden rounded-[10px] border border-line transition-[max-width] duration-300"
                    :style="{ maxWidth: ({ pc: 1200, tablet: 768, mobile: 390 })[device] + 'px' }">
                    <div class="flex items-center justify-between gap-3 bg-[#161616] px-4 py-3">
                        <img src="{{ asset('images/reviews/frame.svg') }}" alt="" width="46" height="10" class="h-2.5 w-[46px] shrink-0 max-sm:hidden">
                        <p class="min-w-0 truncate rounded-md bg-[#0b0b0b] px-4 py-1.5 font-mono text-[13px] leading-normal text-sub"
                            @if ($sources->isNotEmpty()) x-text="source.host" @endif>{{ $sources->isEmpty() ? '(주소 준비 중)' : '' }}</p>
                        @if ($sources->isNotEmpty())
                            <a :href="source.url" target="_blank" rel="noopener noreferrer" class="shrink-0 text-[13px] tracking-[-0.26px] whitespace-nowrap text-white underline">새 창에서 열기 ↗</a>
                        @endif
                    </div>
                    @if ($sources->isNotEmpty())
                        <template x-for="current in (source ? [source] : [])" :key="current.key">
                            <iframe :src="current.url" :title="current.label + ' 미리보기'" loading="lazy" referrerpolicy="no-referrer" class="block h-[703px] w-full border-0 bg-white"></iframe>
                        </template>
                    @elseif ($fallbackImage)
                        <img src="{{ $fallbackImage }}" alt="검수 화면" class="block h-[703px] w-full object-cover object-top">
                    @else
                        <div class="flex h-[703px] items-center justify-center bg-surface text-sm tracking-[-0.28px] text-muted">검수할 화면이 아직 준비되지 않았습니다.</div>
                    @endif
                </div>
                <p class="text-[13px] leading-normal tracking-[-0.26px] text-muted">{{ slot('customer.review.final.caption', '실제 서버에 올라간 오픈 직전 화면입니다. 직접 눌러보며 확인해주세요.') }}</p>
            </section>

            {{-- 체크리스트 · 오류 신고 · 최종 승인 --}}
            <aside class="flex shrink-0 flex-col gap-6 border-line bg-black px-4 py-6 max-lg:border-t lg:h-full lg:w-[420px] lg:border-l lg:px-8 lg:pt-9 lg:pb-8" aria-label="Final check">
                <div class="rv-scroll min-h-0 flex-1 lg:overflow-y-auto">
                    <div class="flex items-baseline gap-3 pb-2.5 whitespace-nowrap">
                        <h2 class="font-display text-[32px] leading-normal font-semibold tracking-[-0.96px]">Final check</h2>
                        <p class="font-serif text-xl text-sub italic">Before we go live.</p>
                    </div>
                    @if ($open)
                        <p class="text-sm leading-[1.55] tracking-[-0.28px] text-sub">{{ slot('customer.review.final.hint', '오픈 전 마지막 확인입니다. 항목을 직접 확인하고 체크해주세요.') }}</p>
                    @endif

                    <div class="flex items-center justify-between pt-6 pb-2 whitespace-nowrap">
                        <h3 class="text-base font-bold tracking-[-0.32px]">체크리스트</h3>
                        <p class="font-mono text-[13px] text-sub"><span x-text="checked"></span> / <span x-text="items.length"></span></p>
                    </div>
                    <ul>
                        <template x-for="item in items" :key="item.id">
                            <li class="border-t border-line">
                                <x-customer.checkbox x-bind:checked="item.checked" x-bind:disabled="!open || busy" @click.prevent="toggle(item)"
                                    class="w-full py-3.5 text-[15px] leading-normal tracking-[-0.3px]">
                                    <span x-text="item.label" :class="item.checked ? 'text-sub line-through' : 'text-white'"></span>
                                </x-customer.checkbox>
                            </li>
                        </template>
                    </ul>
                    <p x-show="!items.length" x-cloak class="border-t border-line py-5 text-sm leading-normal tracking-[-0.28px] text-muted">등록된 체크리스트가 없습니다.</p>

                    <div class="flex items-center justify-between pt-7 pb-2 whitespace-nowrap">
                        <h3 class="text-base font-bold tracking-[-0.32px]">오류 신고</h3>
                        <p class="text-[13px] tracking-[-0.26px] text-sub"><span x-text="issues.length"></span>건</p>
                    </div>
                    <ul>
                        <template x-for="issue in issues" :key="issue.id">
                            <li class="flex items-start gap-3.5 border-t border-line py-3.5">
                                <span class="font-mono text-[13px] whitespace-nowrap text-muted" x-text="issue.time"></span>
                                <div class="flex min-w-0 flex-1 flex-col gap-1">
                                    <p class="text-[15px] leading-[1.55] tracking-[-0.3px]" :class="issue.status === 'done' ? 'text-sub' : 'text-white'" x-text="issue.title"></p>
                                    <p x-show="issue.meta" class="text-[13px] tracking-[-0.26px] text-muted" x-text="issue.meta"></p>
                                </div>
                                <span class="text-[13px] font-medium tracking-[-0.26px] whitespace-nowrap" :class="issue.status === 'done' ? 'text-muted' : 'text-white'" x-text="issue.status_label"></span>
                            </li>
                        </template>
                    </ul>
                    @if ($open)
                        <div class="border-t border-line pt-3.5">
                            <button type="button" @click="openIssue()" class="text-sm font-medium tracking-[-0.28px] text-white underline">+ 오류 신고하기</button>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col gap-3.5">
                    @if ($open)
                        <p class="text-[13px] leading-[1.55] tracking-[-0.26px] text-muted">
                            {{ slot('customer.review.final.note', '체크리스트를 모두 확인하고 신고한 오류가 처리되면 최종 승인할 수 있습니다.') }}
                            @if ($project->opens_on)
                                승인 후 {{ $project->opens_on->format('m.d') }} 오픈이 진행됩니다.
                            @endif
                        </p>
                    @endif
                    @if ($open)
                        <p x-show="error && !confirmOpen" x-cloak x-text="error" class="text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
                        <x-customer.button class="w-full disabled:opacity-35!" x-bind:disabled="!canApprove" x-bind:title="blocker" @click="askApprove()">최종 승인 · 오픈 진행</x-customer.button>
                    @else
                        <p class="rounded-[10px] border border-line px-4 py-3.5 text-sm leading-[1.55] tracking-[-0.28px] text-sub">
                            <span class="font-medium text-white">{{ $review->status->label() }}</span>
                            @if ($review->decided_at)
                                · <span class="font-mono text-xs">{{ $review->decided_at->format('m.d H:i') }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            </aside>
        </div>

        @if ($open)
            {{-- 오류 신고 --}}
            <div x-show="issueOpen" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="rv-issue-title"
                class="fixed inset-0 z-50 flex overflow-y-auto bg-black/72 p-4" @keydown.escape.window="closeModal()" @click.self="closeModal()">
                <form class="m-auto flex w-full max-w-[600px] flex-col gap-6 rounded-2xl border border-line bg-[#111] px-5 pt-8 pb-6 sm:px-10 sm:pt-10 sm:pb-8" @submit.prevent="submitIssue()">
                    <h2 id="rv-issue-title" class="text-[26px] leading-normal font-bold tracking-[-0.78px]">오류 신고하기</h2>

                    <div class="flex flex-col gap-2">
                        <label for="issue-title" class="flex items-center gap-1 text-[15px] leading-normal font-medium tracking-[-0.3px]">제목 <span class="text-danger" aria-hidden="true">*</span></label>
                        <input id="issue-title" x-ref="issueTitle" x-model="form.title" type="text" maxlength="120" required placeholder="어떤 문제인가요?"
                            class="h-[52px] w-full border-b border-white/30 bg-transparent text-base tracking-[-0.32px] text-white transition-colors placeholder:text-white/40 focus:border-white focus:outline-none">
                        <p x-show="errors.title" x-cloak x-text="errors.title?.[0]" class="text-[13px] tracking-[-0.26px] text-danger"></p>
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <label for="issue-device" class="flex items-center gap-1 text-[15px] leading-normal font-medium tracking-[-0.3px]">기기 <span class="text-danger" aria-hidden="true">*</span></label>
                            <select id="issue-device" x-model="form.device" class="h-[52px] w-full border-b border-white/30 bg-transparent text-base tracking-[-0.32px] text-white focus:border-white focus:outline-none">
                                @foreach ($devices as $device)
                                    <option value="{{ $device->value }}" class="bg-[#111]">{{ $device->label() }}</option>
                                @endforeach
                            </select>
                            <p x-show="errors.device" x-cloak x-text="errors.device?.[0]" class="text-[13px] tracking-[-0.26px] text-danger"></p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="issue-page" class="text-[15px] leading-normal font-medium tracking-[-0.3px]">페이지</label>
                            <input id="issue-page" x-model="form.page" type="text" maxlength="150" placeholder="예: 메인"
                                class="h-[52px] w-full border-b border-white/30 bg-transparent text-base tracking-[-0.32px] text-white transition-colors placeholder:text-white/40 focus:border-white focus:outline-none">
                            <p x-show="errors.page" x-cloak x-text="errors.page?.[0]" class="text-[13px] tracking-[-0.26px] text-danger"></p>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="issue-body" class="flex items-center gap-1 text-[15px] leading-normal font-medium tracking-[-0.3px]">내용 <span class="text-danger" aria-hidden="true">*</span></label>
                        <textarea id="issue-body" x-model="form.body" rows="1" maxlength="2000" required placeholder="발생 위치와 증상을 적어주세요" class="rv-textarea"></textarea>
                        <p x-show="errors.body" x-cloak x-text="errors.body?.[0]" class="text-[13px] tracking-[-0.26px] text-danger"></p>
                    </div>

                    <p x-show="error" x-cloak x-text="error" class="text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
                    <div class="flex items-center justify-end gap-2.5">
                        <x-customer.button variant="outline" @click="cancelIssue()">취소</x-customer.button>
                        <x-customer.button type="submit" x-bind:disabled="busy">신고하기</x-customer.button>
                    </div>
                </form>
            </div>

            {{-- 최종 승인 확인 --}}
            <div x-show="confirmOpen" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="rv-final-title"
                class="fixed inset-0 z-50 flex overflow-y-auto bg-black/72 p-4" @keydown.escape.window="closeModal()" @click.self="closeModal()">
                <div class="m-auto w-full max-w-[600px] rounded-2xl border border-line bg-[#111] px-5 pt-8 pb-6 sm:px-10 sm:pt-10 sm:pb-8">
                    <h2 id="rv-final-title" class="text-[26px] leading-normal font-bold tracking-[-0.78px]">{{ slot('customer.review.final.confirm_title', '최종 승인하고 오픈을 진행할까요?') }}</h2>
                    <p class="pt-2.5 text-[15px] leading-[1.6] tracking-[-0.3px] text-sub">{{ slot('customer.review.final.confirm_desc', '승인하면 담당자에게 알려 오픈 작업이 진행됩니다. 승인 뒤에는 체크리스트와 오류 신고를 바꿀 수 없습니다.') }}</p>
                    <p x-show="error" x-cloak x-text="error" class="pt-4 text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
                    <div class="flex items-center justify-end gap-2.5 pt-8">
                        <x-customer.button variant="outline" @click="closeModal()">취소</x-customer.button>
                        <x-customer.button @click="approve()" x-bind:disabled="busy">최종 승인</x-customer.button>
                    </div>
                </div>
            </div>
        @endif
        @include('customer.reviews.partials.expired')
    </div>
@endsection
