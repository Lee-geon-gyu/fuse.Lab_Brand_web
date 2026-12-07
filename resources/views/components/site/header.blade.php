{{-- 사이트 공통 헤더 (Figma `header` 345:10294). 메인 히어로 위에 겹치도록 fixed. 오른쪽 메뉴 아이콘을 누르면 MENU 패널이 열림 --}}
@php
    $links = [
        ['label' => 'Home', 'href' => route('home')],
        ['label' => 'Portfolio', 'href' => route('portfolio.index')],
        ['label' => 'Services', 'href' => route('home').'#services'],
        ['label' => 'Why Us', 'href' => route('home').'#why-us'],
        ['label' => 'Contact', 'href' => route('home').'#contact'],
    ];
    $user = auth()->user();
    $isAdmin = (bool) $user?->isAdmin();
    $accountUrl = $isAdmin ? route('admin.dashboard') : ($user ? route('customer.home') : route('login'));
@endphp
<header x-data="siteHeader" @keydown.escape.window="close()"
    class="site-header fixed inset-x-0 top-0 z-50 h-20 bg-white/5">
    <div class="relative flex h-full items-center justify-between px-5 lg:px-15">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="fuse.lab 홈">
            <img src="{{ asset('images/brand/logo-header.svg') }}" alt="fuse.lab" width="177" height="36"
                class="h-7 w-auto lg:h-[36.494px]">
        </a>

        {{-- 시안(1920)의 메뉴 위치는 화면 가운데와 3px 차이라 가운데 정렬로 둠 --}}
        <nav class="absolute top-0 left-1/2 hidden h-20 -translate-x-1/2 items-center gap-10 lg:flex xl:gap-14" aria-label="주 메뉴">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" class="font-display text-lg font-medium text-white transition-opacity hover:opacity-60">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1.5">
            <a href="{{ $accountUrl }}" class="p-2.5" aria-label="{{ $user ? '마이페이지' : '로그인' }}">
                <img src="{{ asset('images/ui/icon-user.svg') }}" alt="" width="24" height="24">
            </a>
            <button type="button" class="p-2.5" @click="show()" :aria-expanded="open" aria-controls="site-menu" aria-label="메뉴">
                <img src="{{ asset('images/ui/icon-menu.svg') }}" alt="" width="24" height="24">
            </button>
        </div>
    </div>

    {{-- MENU 패널 (345:10386). 1920 기준 top 27 · right 58 · 폭 202. 계정 메뉴 아래에 DARK 토글을 세로로 쌓음 --}}
    <div id="site-menu" x-cloak x-show="open" @click.outside="close()"
        class="absolute top-4 right-5 flex w-[202px] flex-col gap-6 rounded-lg bg-black/20 px-3.5 py-2 backdrop-blur-[10px] lg:top-[27px] lg:right-[58px]">
        <div class="flex items-center justify-between">
            <p class="font-display text-xs font-bold text-white/40">MENU</p>
            <button type="button" @click="close()" class="-m-1 p-1" aria-label="메뉴 닫기">
                <img src="{{ asset('images/ui/icon-close-circle.svg') }}" alt="" width="12" height="12">
            </button>
        </div>

        {{-- 넓은 화면은 가운데 주 메뉴가 있어 패널에는 계정 메뉴만 둠 --}}
        <nav class="flex flex-col gap-3 lg:hidden" aria-label="모바일 메뉴">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @click="close()" class="font-display text-base font-bold tracking-[-0.04em] text-white">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex flex-col items-start gap-2">
            <ul class="flex flex-col gap-3 font-display text-base font-bold tracking-[-0.04em] whitespace-nowrap text-white">
                @if ($user)
                    <li><a href="{{ $accountUrl }}" class="hover:opacity-60">{{ $isAdmin ? '관리자' : '마이페이지' }}</a></li>
                    <li>
                        <form method="POST" action="{{ $isAdmin ? route('admin.logout') : route('logout') }}">
                            @csrf
                            <button type="submit" class="hover:opacity-60">로그아웃</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}" class="hover:opacity-60">로그인</a></li>
                    <li><a href="{{ route('register') }}" class="hover:opacity-60">회원가입</a></li>
                @endif
            </ul>

            {{-- 테마 표기 토글: 라이트 시안이 없어 상태 표기와 data-theme 지정만 함 --}}
            <button type="button" @click="toggleTheme()" :aria-pressed="theme === 'light'" aria-label="테마 전환"
                class="flex w-[118px] items-center justify-center gap-2.5 rounded-full bg-white/10 px-[11px] py-2 transition-colors hover:bg-white/20">
                <span class="size-5 shrink-0 rounded-full" :class="theme === 'dark' ? 'bg-white' : 'border-2 border-white'"></span>
                <span class="font-display text-base leading-[normal] font-bold tracking-[-0.04em]" x-text="theme === 'dark' ? 'DARK' : 'LIGHT'">DARK</span>
            </button>
        </div>
    </div>
</header>
