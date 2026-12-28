{{-- 고객 서브내비 (Figma SubNav). 마이페이지 · 계정 설정 위에 붙음 --}}
@php
    // href 가 없는 항목은 연결된 프로젝트가 없어 갈 곳이 없음
    $links = [
        ['label' => '프로젝트 현황', 'href' => $homeUrl, 'on' => $active === 'project'],
        ['label' => $pending > 0 ? '확인 요청 '.$pending : '확인 요청', 'href' => $hasProject ? $reviewUrl : null, 'on' => false],
        ['label' => '산출물', 'href' => $hasProject ? $homeUrl.'#files' : null, 'on' => false],
        ['label' => '견적 · 결제', 'href' => $hasProject ? $homeUrl.'#estimate' : null, 'on' => false],
        ['label' => '계정', 'href' => route('customer.account.edit'), 'on' => $active === 'account'],
    ];
@endphp
<div class="flex flex-col gap-3 border-y border-line leading-[1.2] px-5 py-4 md:px-10 lg:flex-row lg:items-center lg:justify-between xl:px-30 xl:py-[22px]">
    <div class="flex min-w-0 items-center gap-3.5">
        <p class="shrink-0 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] text-white">{{ auth()->user()->name }} 님</p>
        <p class="truncate font-mono text-[13px] text-muted" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</p>
    </div>
    <nav class="-mx-5 flex items-center gap-6 overflow-x-auto px-5 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] whitespace-nowrap md:-mx-10 md:px-10 lg:mx-0 lg:gap-9 lg:px-0" aria-label="고객 메뉴"
        x-data x-init="const on = $el.querySelector('[aria-current]'); if (on) $el.scrollLeft += on.getBoundingClientRect().left - $el.getBoundingClientRect().left - ($el.clientWidth - on.offsetWidth) / 2">
        @foreach ($links as $link)
            @if ($link['href'])
                <a href="{{ $link['href'] }}"
                    @class(['transition-colors hover:text-white', 'text-white underline underline-offset-4' => $link['on'], 'text-muted' => ! $link['on']])
                    @if ($link['on']) aria-current="page" @endif>{{ $link['label'] }}</a>
            @else
                <span class="cursor-default text-muted opacity-40" aria-disabled="true" title="연결된 프로젝트가 생기면 쓸 수 있습니다">{{ $link['label'] }}</span>
            @endif
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="contents">
            @csrf
            <button type="submit" class="text-muted transition-colors hover:text-white">로그아웃</button>
        </form>
    </nav>
</div>
