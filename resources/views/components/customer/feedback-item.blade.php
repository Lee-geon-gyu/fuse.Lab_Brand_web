{{--
    의견 한 줄 (Figma Customer/FeedbackItem): 번호 핀 + 의견 + (페이지 · 시각 · 동작)
    - bind: Alpine 식(예: c)을 주면 c.no · c.body · c.page_label · c.time 을 x-text 로 그림 (x-for 안에서 씀)
    - active-bind: 핀을 선택 상태(흰 테두리)로 그리는 Alpine 식. muted-bind: 글자를 회색으로 줄이는 Alpine 식 (작성 중인 의견)
    - 슬롯: 마지막 칸의 동작(수정 · 삭제 · 상태)
--}}
@props(['no' => 1, 'body' => '', 'page' => '', 'time' => '', 'muted' => false, 'bind' => null, 'activeBind' => null, 'mutedBind' => null])
<div {{ $attributes->class(['flex items-start gap-3.5 border-t border-line py-5']) }}>
    @if ($bind)
        <x-customer.pin :bind="$bind.'.no'" :active-bind="$activeBind" />
    @else
        <x-customer.pin :no="$no" :active="$muted" />
    @endif
    <div class="flex min-w-0 flex-1 flex-col gap-2">
        <p @class(['text-[15px] leading-[1.55] tracking-[-0.3px]', 'text-white' => ! $muted, 'text-sub' => $muted])
            @if ($mutedBind) x-bind:class="{{ $mutedBind }} ? 'text-sub' : 'text-white'" @endif
            @if ($bind) x-text="{{ $bind }}.body" @endif>{{ $bind ? '' : $body }}</p>
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-muted">
            <span class="text-[13px] tracking-[-0.26px]" @if ($bind) x-text="{{ $bind }}.page_label" @endif>{{ $bind ? '' : $page }}</span>
            <span class="font-mono text-xs" @if ($bind) x-text="{{ $bind }}.time" @endif>{{ $bind ? '' : $time }}</span>
            {{ $slot }}
        </div>
    </div>
</div>
