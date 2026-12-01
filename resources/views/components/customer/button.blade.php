{{--
    고객 포털 버튼 (Figma Customer/Button)
    - variant: primary(보라 채움) · outline(흰 테두리)
    - href 가 있으면 링크(<a>), 없으면 <button type="$type">
--}}
@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])
@php
    $classes = 'inline-flex items-center justify-center rounded-[10px] px-7 py-4 text-base leading-[1.2] font-medium tracking-[-0.32px] whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent disabled:cursor-not-allowed disabled:opacity-50 '
        .($variant === 'outline'
            ? 'border border-white/60 text-white hover:bg-white/10'
            : 'bg-[#5b18f1] text-white hover:bg-[#6a2cf6]');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
