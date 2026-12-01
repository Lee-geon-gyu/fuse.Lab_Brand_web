{{-- 선택 상자 (Figma Admin/Select: 아래 선 + ▾) --}}
@props(['name'])
<label class="relative inline-flex items-center border-b border-line-strong">
    <select name="{{ $name }}" {{ $attributes->class('appearance-none bg-transparent py-2.5 pr-9 pl-3 text-sm text-white focus:outline-none') }}>
        {{ $slot }}
    </select>
    <span class="pointer-events-none absolute right-3 text-xs text-muted" aria-hidden="true">▾</span>
</label>
