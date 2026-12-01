{{-- 관리자 메뉴 한 줄 (Figma Admin/NavItem Default·Active) --}}
@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class(['flex h-11 w-full items-center gap-3 text-[15px] whitespace-nowrap', 'font-medium text-white' => $active, 'text-muted hover:text-sub' => ! $active]) }}>
    <span class="relative size-1.5 shrink-0">
        @if ($active)
            <img src="{{ asset('images/ui/admin-indicator-active.svg') }}" alt="" width="6" height="6" class="absolute inset-0 size-full">
        @else
            <img src="{{ asset('images/ui/admin-indicator.svg') }}" alt="" width="32" height="32" class="absolute inset-0 size-full">
        @endif
    </span>
    {{ $slot }}
</a>
