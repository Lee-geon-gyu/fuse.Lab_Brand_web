{{-- 수정 요청 확인 모달 (Figma B 수정 요청 확인) · 승인 확인. reviewWorkspace 안에서 confirmOpen 으로 열림 --}}
@props(['approveTitle' => '이대로 승인할까요?', 'approveAction' => '승인하기'])
<div x-show="confirmOpen" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-labelledby="rv-confirm-title"
    class="fixed inset-0 z-50 flex overflow-y-auto bg-black/72 p-4" @keydown.escape.window="confirmOpen = false" @click.self="confirmOpen = false">
    <div class="m-auto w-full max-w-[600px] rounded-2xl border border-line bg-[#111] px-5 pt-8 pb-6 sm:px-10 sm:pt-10 sm:pb-8">
        <h2 id="rv-confirm-title" class="text-[26px] leading-normal font-bold tracking-[-0.78px]">
            <span x-show="mode === 'request'">{{ slot('customer.review.confirm.title', '수정 요청을 보낼까요?') }}</span>
            <span x-show="mode === 'approve'" x-cloak>{{ $approveTitle }}</span>
        </h2>
        <p class="pt-2.5 pb-6 text-[15px] leading-[1.6] tracking-[-0.3px] text-sub">
            <template x-if="mode === 'request'">
                <span>아래 의견 <span x-text="draftCount"></span>건과 전체 의견이 담당자에게 전달됩니다. {{ slot('customer.review.confirm.notice', '보낸 의견은 고칠 수 없으니, 반영된 새 버전이 올라오면 다시 확인해 주세요.') }}</span>
            </template>
            <template x-if="mode === 'approve'">
                <span>{{ slot('customer.review.confirm.approve', '확인이 끝나면 담당자에게 알려 다음 단계를 진행합니다.') }}<template x-if="draftCount > 0"> 작성해 둔 의견 <span x-text="draftCount"></span>건도 함께 전달됩니다.</template></span>
            </template>
        </p>

        <template x-if="mode === 'request'">
            <div>
                <template x-for="c in comments.filter((item) => item.status === 'draft')" :key="c.id">
                    <x-customer.feedback-item bind="c" active-bind="false" />
                </template>
                <div x-show="overall.trim()" x-cloak class="flex flex-col gap-1.5 border-y border-line py-5">
                    <p class="text-[13px] tracking-[-0.26px] text-muted">전체 의견</p>
                    <p class="text-[15px] leading-[1.55] tracking-[-0.3px] whitespace-pre-line text-white" x-text="overall"></p>
                </div>
            </div>
        </template>

        <p x-show="error" x-cloak x-text="error" class="pt-4 text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
        <div class="flex items-center justify-end gap-2.5 pt-6">
            <x-customer.button variant="outline" @click="confirmOpen = false">취소</x-customer.button>
            <x-customer.button @click="decide()" x-bind:disabled="busy">
                <span x-show="mode === 'request'">보내기</span>
                <span x-show="mode === 'approve'" x-cloak>{{ $approveAction }}</span>
            </x-customer.button>
        </div>
    </div>
</div>
