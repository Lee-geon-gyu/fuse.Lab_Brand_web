{{-- 관리자 버튼 (Figma Customer/Button). variant: primary(보라 채움) · outline(흰 테두리). size: md(44px) · lg(로그인·가입 화면 52px). href 가 있으면 링크 --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit'])
@php
    $classes = ['inline-flex items-center justify-center font-medium whitespace-nowrap', 'h-11 rounded-lg px-6 text-sm' => $size === 'md', 'rounded-[10px] px-7 py-4 text-base tracking-[-0.32px]' => $size === 'lg', 'bg-accent text-white hover:brightness-110' => $variant === 'primary', 'border border-white/60 text-white hover:border-white' => $variant === 'outline'];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
