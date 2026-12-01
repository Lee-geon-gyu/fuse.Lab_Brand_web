{{--
    리뷰 핀 (Figma Customer/Pin). 보라 원 + 번호, 선택(active)이면 흰 테두리와 그림자
    - bind: Alpine 식(예: c.no)을 주면 번호를 x-text 로 그림. active-bind: 선택 상태 Alpine 식
--}}
@props(['no' => 1, 'active' => false, 'bind' => null, 'activeBind' => null])
<span {{ $attributes->class([
    'inline-flex size-7 shrink-0 items-center justify-center rounded-[14px] bg-accent font-display text-[13px] leading-none font-semibold text-white',
    'border-2 border-white drop-shadow-[0px_4px_6px_rgba(0,0,0,0.5)]' => $active,
]) }} @if ($activeBind) x-bind:class="{ 'border-2 border-white drop-shadow-[0px_4px_6px_rgba(0,0,0,0.5)]': {{ $activeBind }} }" @endif>
    @if ($bind)
        <span x-text="{{ $bind }}"></span>
    @else
        {{ $no }}
    @endif
</span>
