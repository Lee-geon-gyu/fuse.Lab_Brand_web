{{-- 약관 보기 창. window 이벤트 open-terms(detail: terms·privacy·marketing)로 열림 --}}
<div x-data="{ modal: null, opener: null }"
    @open-terms.window="opener = document.activeElement; modal = $event.detail; $nextTick(() => setTimeout(() => $refs.close.focus(), 50))"
    @keydown.escape.window="if (modal) { modal = null; opener?.focus() }">
    <template x-teleport="body">
        <div x-cloak x-show="modal" x-transition.opacity @click.self="modal = null; opener?.focus()" data-lenis-prevent
            class="fixed inset-0 z-60 grid place-items-center overscroll-contain bg-black/80 p-5 text-left" role="dialog" aria-modal="true" aria-label="약관 보기">
            <div class="max-h-[80svh] w-full max-w-[560px] overflow-y-auto overscroll-contain rounded-[14px] border border-line-strong bg-surface p-6 sm:p-8">
                @foreach (['terms' => '이용약관', 'privacy' => '개인정보 수집 · 이용 동의', 'marketing' => '마케팅 정보 수신 동의'] as $type => $title)
                    <div x-show="modal === '{{ $type }}'">
                        <h2 class="pb-4 text-xl font-bold text-white">{{ $title }}</h2>
                        <x-customer.terms-body :type="$type" />
                    </div>
                @endforeach
                <div class="pt-6 text-right">
                    <x-customer.button x-ref="close" variant="outline" class="px-5 py-3" @click="modal = null; opener?.focus()">닫기</x-customer.button>
                </div>
            </div>
        </div>
    </template>
</div>
