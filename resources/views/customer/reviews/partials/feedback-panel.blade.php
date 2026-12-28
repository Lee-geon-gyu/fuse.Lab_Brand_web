{{--
    오른쪽 Feedback 패널 (A 문서 확인 · B 화면 리뷰 공용). reviewWorkspace 안에서 그림
    - $hint 안내, $note 하단 안내, $approveLabel 왼쪽 버튼, $canSign 이면 왼쪽 버튼이 '동의 및 서명'
--}}
@props(['review', 'hint', 'note', 'approveLabel', 'canSign' => false])
<aside class="flex shrink-0 flex-col gap-6 border-line bg-black px-4 py-6 max-lg:border-t lg:h-full lg:w-[420px] lg:border-l lg:px-8 lg:pt-9 lg:pb-8" aria-label="Feedback">
    <div class="rv-scroll min-h-0 flex-1 lg:overflow-y-auto">
        <div class="flex items-baseline gap-3 pb-2.5 whitespace-nowrap">
            <h2 class="font-display text-[32px] leading-normal font-semibold tracking-[-0.96px]">Feedback</h2>
            <p class="font-display text-lg text-sub"><span x-text="count"></span> notes</p>
        </div>
        @if ($open)
            <p class="text-sm leading-[1.55] tracking-[-0.28px] text-sub">{{ $hint }}</p>
        @endif

        <div class="mt-5">
            <template x-for="c in list" :key="c.id">
                <x-customer.feedback-item bind="c" active-bind="c.composing || activeId === c.id" muted-bind="c.composing"
                    class="cursor-pointer" x-on:click="c.composing || pick(c.id)">
                    <template x-if="c.composing">
                        <span class="text-[13px] tracking-[-0.26px] text-white">작성 중</span>
                    </template>
                    <template x-if="!c.composing && c.editable">
                        <span class="text-[13px] tracking-[-0.26px]">
                            <button type="button" class="transition hover:text-white" @click.stop="edit(c)">수정</button>
                            ·
                            <button type="button" class="transition hover:text-white" @click.stop="remove(c)">삭제</button>
                        </span>
                    </template>
                    <template x-if="!c.composing && !c.editable">
                        <span class="text-[13px] tracking-[-0.26px]" x-text="c.status_label"></span>
                    </template>
                </x-customer.feedback-item>
            </template>
            <p x-show="!list.length" x-cloak class="border-t border-line py-5 text-sm leading-normal tracking-[-0.28px] text-muted">
                {{ slot('customer.review.empty', '아직 남긴 의견이 없습니다.') }}
            </p>
        </div>

        <div class="flex flex-col gap-2 border-t border-line pt-5">
            <label for="rv-overall" class="text-[15px] leading-normal font-medium tracking-[-0.3px]">{{ slot('customer.review.overall.label', '전체 의견 (선택)') }}</label>
            <textarea id="rv-overall" x-model="overall" rows="1" maxlength="2000" :readonly="!open"
                placeholder="{{ slot('customer.review.overall.placeholder', '전체 의견을 입력하세요') }}" class="rv-textarea"></textarea>
        </div>
    </div>

    <div class="flex flex-col gap-3.5">
        @if ($open)
            <p class="text-[13px] leading-[1.55] tracking-[-0.26px] text-muted">{{ $note }}</p>
            <p x-show="error && !confirmOpen && !signOpen" x-cloak x-text="error" class="text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
            <div class="flex items-start gap-2.5">
                @if ($canSign)
                    <x-customer.button variant="outline" class="min-w-0 flex-1 px-3!" @click="askSign()">{{ $approveLabel }}</x-customer.button>
                @else
                    <x-customer.button variant="outline" class="min-w-0 flex-1 px-3!" @click="ask('approve')">{{ $approveLabel }}</x-customer.button>
                @endif
                <x-customer.button class="min-w-0 flex-1 px-3!" @click="ask('request')">수정 요청 보내기 (<span x-text="draftCount"></span>)</x-customer.button>
            </div>
        @else
            <p class="rounded-[10px] border border-line px-4 py-3.5 text-sm leading-[1.55] tracking-[-0.28px] text-sub">
                <span class="font-medium text-white">{{ $review->status->label() }}</span>
                @if ($review->decided_at)
                    · <span class="font-mono text-xs">{{ $review->decided_at->format('m.d H:i') }}</span>
                @endif
                <br>이미 응답을 마친 요청이라 의견을 바꿀 수 없습니다.
            </p>
        @endif
    </div>
</aside>
