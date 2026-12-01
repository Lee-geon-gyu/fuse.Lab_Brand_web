{{-- HTML·CSS·JS 코드 입력 칸 (편집 화면 탭용, @include 로 $name · $label · $value · $help · $placeholder 를 넘김). 관리자가 적은 그대로 사이트에 출력됨 --}}
<div class="flex flex-col gap-3 py-5">
    <label for="page-{{ $name }}" class="text-[13px] leading-5 text-muted">{{ $help }}</label>
    <textarea id="page-{{ $name }}" name="{{ $name }}" spellcheck="false" wrap="off" aria-label="{{ $label }}" placeholder="{{ $placeholder }}"
        class="page-code min-h-[480px] w-full resize-y rounded-lg border border-line-strong bg-surface px-5 py-[18px] font-mono text-[13px] leading-6 text-white placeholder:text-muted focus:border-accent focus:outline-none">{{ old($name, $value) }}</textarea>
    @error($name)<p class="text-[13px] text-danger">{{ $message }}</p>@enderror
</div>
