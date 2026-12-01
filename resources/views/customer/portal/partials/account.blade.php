{{-- 마이페이지 Account 구역 (로그인 계정 · 알림 수신 · 연락처 · 계정 설정) --}}
<div class="flex min-w-0 flex-col">
    <x-customer.section-title title="Account" :tagline="slot('my.account.tagline', 'Your settings.')" />
    @foreach ([
        ['label' => '로그인 계정', 'value' => $account['login']],
        ['label' => '알림 수신', 'value' => $account['notify']],
        ['label' => '연락처', 'value' => $account['phone']],
    ] as $row)
        <div class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px]">
            <span class="shrink-0 text-sub">{{ $row['label'] }}</span>
            <span class="min-w-0 truncate text-right font-medium text-white" title="{{ $row['value'] }}">{{ $row['value'] }}</span>
        </div>
    @endforeach
    <a href="{{ route('customer.account.edit') }}"
        class="flex items-center justify-between gap-4 border-t border-line py-4 text-[15px] leading-[1.2] tracking-[-0.3px] transition-colors hover:text-white">
        <span class="text-sub">계정 설정</span>
        <span class="font-medium text-white" aria-hidden="true">→</span>
    </a>
</div>
