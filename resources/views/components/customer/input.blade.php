{{--
    밑줄 입력칸 (Figma Customer/Input). 상태: 기본 · 오류(빨간 밑줄 + 메시지)
    - 오류는 $errors 에서 name 으로 읽음. error 로 직접 넘길 수도 있음
    - class 는 바깥 묶음에, 나머지 속성(x-model, autocomplete 등)은 input 에 붙음
    - 비밀번호 칸은 다시 그릴 때 값을 비움
--}}
@props(['name', 'label', 'type' => 'text', 'required' => false, 'helper' => null, 'value' => null, 'error' => null])
@php
    $id = $attributes->get('id', 'field-'.$name);
    $message = $error ?? $errors->first($name);
    $current = $type === 'password' ? null : old($name, $value);
@endphp
<div {{ $attributes->only('class')->class(['flex min-w-0 flex-col gap-2']) }}>
    <label for="{{ $id }}" class="flex items-center gap-1 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] text-white">
        {{ $label }}
        @if ($required)
            <span class="font-kr text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" @required($required)
        @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-note" @elseif ($helper) aria-describedby="{{ $id }}-note" @endif
        {{ $attributes->except(['class', 'id'])->class([
            'customer-field h-[52px] w-full border-b bg-transparent text-base tracking-[-0.32px] text-white transition-colors placeholder:text-white/40 focus:outline-none',
            'font-display' => $type === 'email',
            'font-kr' => $type === 'password',
            'border-danger' => $message,
            'border-white/30 focus:border-white' => ! $message,
        ]) }}>
    @if ($message)
        <p id="{{ $id }}-note" class="text-[13px] leading-[1.2] tracking-[-0.26px] text-danger">{{ $message }}</p>
    @elseif ($helper)
        <p id="{{ $id }}-note" class="text-[13px] leading-[1.2] tracking-[-0.26px] text-white/45">{{ $helper }}</p>
    @endif
</div>
