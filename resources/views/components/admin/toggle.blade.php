{{-- 켜고 끄기 (Figma Admin/Toggle 36×20). 폼 체크박스로 동작하며 그림은 Figma 에셋을 씀 --}}
@props(['name', 'label', 'checked' => false, 'value' => '1'])
<label {{ $attributes->class('relative inline-flex h-5 w-9 shrink-0 cursor-pointer') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" class="peer sr-only" role="switch" aria-label="{{ $label }}" @checked($checked)>
    <img src="{{ asset('images/ui/admin-toggle-off.svg') }}" alt="" width="36" height="20" class="absolute inset-0 size-full peer-checked:hidden">
    <img src="{{ asset('images/ui/admin-toggle-on.svg') }}" alt="" width="36" height="20" class="absolute inset-0 hidden size-full peer-checked:block">
    <span class="absolute -inset-0.5 rounded-full peer-focus-visible:outline-2 peer-focus-visible:outline-accent"></span>
</label>
