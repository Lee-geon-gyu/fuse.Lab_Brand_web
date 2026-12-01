{{-- 상태 표시 (Figma Admin/Status). tone: accent(접수) · white(검토·대기) · muted(완료) · danger(반려) --}}
@props(['tone' => 'accent'])
@php
    [$dot, $text] = match ($tone) {
        'white' => ['admin-dot-white.svg', 'text-white'],
        'muted' => ['admin-dot-muted.svg', 'text-muted'],
        'danger' => ['admin-dot-danger.svg', 'text-danger'],
        default => ['admin-indicator-active.svg', 'text-accent'],
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-2 text-[13px] font-medium whitespace-nowrap', $text]) }}>
    <img src="{{ asset('images/ui/'.$dot) }}" alt="" width="6" height="6" class="size-1.5">
    {{ $slot }}
</span>
