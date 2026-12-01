{{-- 고객 서브내비 (Figma SubNav). 마이페이지 · 계정 설정 위에 붙음 --}}
@php
    $home = route('customer.home');
    $links = [
        ['label' => '프로젝트 현황', 'href' => $home, 'on' => $active === 'project'],
        ['label' => $pending > 0 ? '확인 요청 '.$pending : '확인 요청', 'href' => $home.'#review', 'on' => false],
        ['label' => '산출물', 'href' => $home.'#files', 'on' => false],
        ['label' => '견적 · 결제', 'href' => $home.'#estimate', 'on' => false],
        ['label' => '계정', 'href' => route('customer.account.edit'), 'on' => $active === 'account'],
    ];
@endphp
<div class="flex flex-col gap-3 border-y border-line leading-[1.2] px-5 py-4 md:px-10 lg:flex-row lg:items-center lg:justify-between xl:px-30 xl:py-[22px]">
    <div class="flex min-w-0 items-center gap-3.5">
        <p class="shrink-0 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] text-white">{{ auth()->user()->name }} 님</p>
        <p class="truncate font-mono text-[13px] text-muted" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</p>
    </div>
    <nav class="-mx-5 flex items-center gap-6 overflow-x-auto px-5 text-[15px] leading-[1.2] font-medium tracking-[-0.3px] whitespace-nowrap md:-mx-10 md:px-10 lg:mx-0 lg:gap-9 lg:px-0" aria-label="고객 메뉴">
        @foreach ($links as $link)
            <a href="{{ $link['href'] }}"
                @class(['transition-colors hover:text-white', 'text-white underline underline-offset-4' => $link['on'], 'text-muted' => ! $link['on']])
                @if ($link['on']) aria-current="page" @endif>{{ $link['label'] }}</a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="contents">
            @csrf
            <button type="submit" class="text-muted transition-colors hover:text-white">로그아웃</button>
        </form>
    </nav>
</div>
