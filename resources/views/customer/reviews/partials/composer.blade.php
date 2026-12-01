{{-- 의견 작성 카드 (Figma B 핀 말풍선). reviewWorkspace 안에서 composer 가 있을 때만 그려짐 --}}
<div class="flex flex-col gap-3.5 rounded-xl border border-line bg-surface-2 px-[18px] pt-[18px] pb-4 shadow-[0px_12px_32px_rgba(0,0,0,0.6)]">
    <template x-if="composer.quote">
        <p class="line-clamp-3 border-l-2 border-accent pl-3 text-[13px] leading-normal tracking-[-0.26px] text-sub" x-text="'“' + composer.quote + '”'"></p>
    </template>
    <textarea x-ref="composerInput" x-model="composer.body" rows="2" maxlength="2000" aria-label="의견 내용"
        placeholder="{{ slot('customer.review.composer.placeholder', '의견을 입력하세요') }}"
        @keydown.escape="cancel()" @keydown.ctrl.enter="save()" @keydown.meta.enter="save()"
        class="min-h-[46px] w-full resize-none bg-transparent text-[15px] leading-[1.55] tracking-[-0.3px] text-white [field-sizing:content] placeholder:text-white/40 focus:outline-none"></textarea>
    <p x-show="error" x-cloak x-text="error" class="text-[13px] leading-normal tracking-[-0.26px] text-danger" role="alert"></p>
    <div class="flex items-center justify-end gap-2">
        <x-customer.button variant="outline" @click="cancel()" class="px-5! py-3!">취소</x-customer.button>
        <x-customer.button @click="save()" x-bind:disabled="busy" class="px-5! py-3!">등록</x-customer.button>
    </div>
</div>
