{{--
    체크박스 (Figma Customer/Checkbox). 켜짐 = 보라 채움 + 체크, 꺼짐 = 흰 테두리
    - class 는 라벨(글자 스타일)에, 나머지 속성(x-model, @change 등)은 input 에 붙음
    - 슬롯이 라벨 글자
--}}
@props(['name' => null, 'value' => '1', 'checked' => false, 'gap' => 'gap-3'])
<label {{ $attributes->only('class')->class(['inline-flex cursor-pointer items-center', $gap]) }}>
    <span class="relative size-5 shrink-0">
        <input type="checkbox" @if ($name) name="{{ $name }}" @endif value="{{ $value }}" @checked($checked)
            {{ $attributes->except('class')->class(['peer absolute inset-0 size-5 cursor-pointer appearance-none rounded-[4px] border border-white/50 bg-transparent transition checked:border-accent checked:bg-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent']) }}>
        <img src="{{ asset('images/customer/check.svg') }}" alt="" width="14" height="14"
            class="pointer-events-none absolute top-[3px] left-[3px] hidden size-3.5 peer-checked:block">
    </span>
    @if (! $slot->isEmpty())
        <span class="min-w-0 leading-5">{{ $slot }}</span>
    @endif
</label>
