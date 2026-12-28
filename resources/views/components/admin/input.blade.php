{{-- 입력 칸 (Figma Customer/Input 을 관리자 인증 화면에서 재사용: 라벨 + 아래 선 + 도움말/오류). mark: 필수 별표 표시(기본은 required 와 같음). 나머지 속성은 input 으로 전달 --}}
@props(['label', 'name', 'type' => 'text', 'required' => false, 'mark' => null, 'hint' => null, 'value' => null])
@php
    $error = $errors->first($name);
    $id = 'f-'.$name;
@endphp
<div {{ $attributes->only('class')->class('flex flex-col gap-2') }}>
    <label for="{{ $id }}" class="flex items-center gap-1 text-[15px] font-medium tracking-[-0.3px] text-white">
        {{ $label }}
        @if ($mark ?? $required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
        @required($required) @if ($error) aria-invalid="true" @endif @if ($error || $hint) aria-describedby="{{ $id }}-note" @endif
        {{ $attributes->except('class')->class([
            'h-[52px] w-full border-b bg-transparent text-base tracking-[-0.32px] text-white placeholder:text-white/40 focus:outline-none',
            'border-white/30 focus:border-accent' => ! $error,
            'border-danger' => $error,
        ]) }}>
    @if ($error)
        <p id="{{ $id }}-note" class="text-[13px] tracking-[-0.26px] text-danger" role="alert">{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-note" class="text-[13px] tracking-[-0.26px] text-white/45">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
