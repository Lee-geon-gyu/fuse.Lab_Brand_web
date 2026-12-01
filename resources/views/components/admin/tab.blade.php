{{-- 탭 한 개 (Figma Admin/Tab). 링크 탭이면 href, 버튼 탭이면 href 없이 쓰고 속성으로 동작을 붙임 --}}
@props(['active' => false, 'href' => null])
@php
    $classes = ['flex flex-col pb-2.5 text-sm whitespace-nowrap', 'border-b border-white font-medium text-white' => $active, 'text-muted hover:text-sub' => ! $active];
@endphp
@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
