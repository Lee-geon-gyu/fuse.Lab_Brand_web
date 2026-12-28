{{-- 사이트 공통 헤더 (Figma `header` 345:10294). 메인 히어로 위에 겹치도록 fixed. 오른쪽 메뉴 아이콘을 누르면 MENU 패널이 열림. 아래로 스크롤하면 위로 접힘 --}}
@php
    $links = [
        ['label' => 'Home', 'href' => route('home'), 'current' => request()->routeIs('home')],
        ['label' => 'Portfolio', 'href' => route('portfolio.index'), 'current' => request()->routeIs('portfolio.*')],
        ['label' => 'Services', 'href' => route('home').'#services'],
        ['label' => 'Why Us', 'href' => route('home').'#why-us'],
        ['label' => 'Contact', 'href' => route('home').'#contact'],
    ];
    // 고객 로그인이 먼저, 없으면 관리자 가드를 확인
    $user = auth('web')->user() ?? auth('admin')->user();
    $isAdmin = (bool) $user?->isAdmin();
    $accountUrl = $isAdmin ? route('admin.dashboard') : ($user ? route('customer.home') : route('login'));
@endphp
<header x-data="siteHeader" @keydown.escape.window="leave()" @pageshow.window="$event.persisted && close()"
    @focusin="fold(false)" :class="folded && '-translate-y-full'"
    class="site-header fixed inset-x-0 top-0 z-50 h-20 bg-white/5 transition-[translate] duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none">
    {{-- 헤더 자체에 흐림을 주면 안쪽 MENU 패널의 흐림이 먹지 않아 따로 깖 (일정 길이 내려가면 보임) --}}
    <div class="pointer-events-none absolute inset-0 bg-black/45 opacity-0 backdrop-blur-lg transition-opacity duration-300 motion-reduce:transition-none" :class="blurred && 'opacity-100!'" aria-hidden="true"></div>
    <div class="site-header__bar relative flex h-full items-center justify-between px-5 lg:px-15">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="fuse.lab 홈">
            <img src="{{ asset('images/brand/logo-header.svg') }}" alt="fuse.lab" width="177" height="36"
                class="h-7 w-auto lg:h-[36.494px]">
        </a>

        {{-- 시안(1920)의 메뉴 위치는 화면 가운데와 3px 차이라 가운데 정렬로 둠 --}}
        <nav class="absolute top-0 left-1/2 hidden h-20 -translate-x-1/2 items-center gap-10 lg:flex xl:gap-14" aria-label="주 메뉴">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @if ($link['current'] ?? false) aria-current="page" @endif class="font-display text-lg font-medium text-white transition-opacity hover:opacity-60">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-1.5">
            <a href="{{ $accountUrl }}" class="p-2.5" aria-label="{{ $user ? ($isAdmin ? '관리자' : '마이페이지') : '로그인' }}">
                <img src="{{ asset('images/ui/icon-user.svg') }}" alt="" width="24" height="24">
            </a>
            <button type="button" class="p-2.5" x-ref="menu" @click.stop="toggle()" :aria-expanded="open" aria-controls="site-menu" aria-label="메뉴">
                <img src="{{ asset('images/ui/icon-menu.svg') }}" alt="" width="24" height="24">
            </button>
        </div>
    </div>

    {{-- MENU 패널 (345:10386). 시안 자리(top 27)는 아이콘과 겹쳐 헤더 바로 아래, 메뉴 버튼 오른쪽 끝에 맞춤 --}}
    <div id="site-menu" x-cloak x-show="open" @click.outside="close()" @focusout="$event.relatedTarget && ! $el.contains($event.relatedTarget) && close()"
        x-transition:enter-start="-translate-y-2 scale-95 opacity-0" x-transition:leave-end="-translate-y-1 scale-95 opacity-0"
        class="origin-top-right transition-[opacity,translate,scale] duration-200 ease-out motion-reduce:transition-none absolute top-[calc(100%+8px)] right-5 flex w-[202px] flex-col gap-6 rounded-lg bg-black/60 px-3.5 py-3 backdrop-blur-[10px] lg:right-15">
        <div class="flex items-center justify-between">
            <p class="font-display text-xs font-bold text-white/40">MENU</p>
            <button type="button" @click="leave()" class="-m-1 p-1" aria-label="메뉴 닫기">
                <img src="{{ asset('images/ui/icon-close-circle.svg') }}" alt="" width="12" height="12">
            </button>
        </div>

        {{-- 넓은 화면은 가운데 주 메뉴가 있어 패널에는 계정 메뉴만 둠 --}}
        <nav class="flex flex-col gap-3 lg:hidden" aria-label="모바일 메뉴">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" @if ($link['current'] ?? false) aria-current="page" @endif @click="close()" class="font-display text-base font-bold tracking-[-0.04em] text-white">{{ $link['label'] }}</a>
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

            {{-- 라이트 시안이 없어 DARK/LIGHT 토글은 두지 않음 --}}
        </div>
    </div>
</header>
