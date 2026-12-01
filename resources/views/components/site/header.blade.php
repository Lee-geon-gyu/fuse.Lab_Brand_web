{{-- 사이트 공통 헤더 (Figma Frame 1597882714). 메인 히어로 위에 겹치도록 fixed --}}
@php
    $links = [
        ['label' => 'Home', 'href' => route('home')],
        ['label' => 'Portfolio', 'href' => route('portfolio.index')],
        ['label' => 'Services', 'href' => route('home').'#services'],
        ['label' => 'Why Us', 'href' => route('home').'#why-us'],
        ['label' => 'Contact', 'href' => route('home').'#contact'],
    ];
    $user = auth()->user();
    $accountUrl = $user?->isAdmin() ? route('admin.dashboard') : ($user ? route('customer.home') : route('login'));
@endphp
<header x-data="siteHeader" @keydown.escape.window="close()"
    class="site-header fixed inset-x-0 top-0 z-50 h-20 bg-white/5 backdrop-blur-md">
    <div class="relative flex h-full items-center justify-between px-5 lg:px-15">
        <a href="{{ route('home') }}" class="shrink-0" aria-label="fuse.lab 홈">
            <img src="{{ asset('images/brand/logo-header.svg') }}" alt="fuse.lab" width="177" height="36"
                class="h-7 w-auto lg:h-[36.494px]">
        </a>

        {{-- 시안(1920)의 메뉴 위치는 화면 가운데와 3px 차이라 가운데 정렬로 두어 1024~1919 폭에서도 오른쪽 토글과 겹치지 않게 함 --}}
        <nav class="absolute top-0 left-1/2 hidden h-20 -translate-x-1/2 items-center gap-10 lg:flex xl:gap-14" aria-label="주 메뉴">
            @foreach ($links as $link)
                <a href="{{ $link['href'] }}" class="font-display text-lg font-medium text-white transition-opacity hover:opacity-60">{{ $link['label'] }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-3 lg:-mr-[18px] lg:gap-[42px]">
            {{-- 테마 표기 토글: 라이트 시안이 없어 상태 표기와 data-theme 지정만 함 --}}
            <button type="button" @click="toggleTheme()" :aria-pressed="theme === 'light'" aria-label="테마 전환"
                class="hidden h-[41px] items-center justify-center gap-2.5 rounded-full bg-white/10 px-[10px] py-2 transition-colors hover:bg-white/20 lg:flex xl:w-[118px] xl:px-[11px]">
                <span class="size-[21px] shrink-0 rounded-full transition" :class="theme === 'dark' ? 'bg-white' : 'border-2 border-white'"></span>
                <span class="hidden font-display text-xl leading-none font-bold tracking-[-0.04em] xl:inline" x-text="theme === 'dark' ? 'DARK' : 'LIGHT'">DARK</span>
            </button>
            <div class="flex items-center gap-3">
                <a href="{{ $accountUrl }}" class="size-9" aria-label="{{ $user ? '마이페이지' : '로그인' }}">
                    <img src="{{ asset('images/ui/icon-user.svg') }}" alt="" width="36" height="36">
                </a>
                <a href="{{ route('admin.dashboard') }}" class="hidden size-9 lg:block" aria-label="관리자">
                    <img src="{{ asset('images/ui/icon-lock.svg') }}" alt="" width="36" height="36">
                </a>
                <button type="button" class="flex size-9 flex-col items-center justify-center gap-1.5 lg:hidden"
                    @click="toggle()" :aria-expanded="open" aria-controls="site-mobile-menu" aria-label="메뉴">
                    <span class="block h-0.5 w-5 bg-white transition" :class="open && 'translate-y-1 rotate-45'"></span>
                    <span class="block h-0.5 w-5 bg-white transition" :class="open && '-translate-y-1 -rotate-45'"></span>
                </button>
            </div>
        </div>
    </div>

    <nav id="site-mobile-menu" x-cloak x-show="open" x-transition.opacity
        class="fixed inset-x-0 top-20 bottom-0 flex flex-col gap-6 bg-black px-5 pt-10 lg:hidden" aria-label="모바일 메뉴">
        @foreach ($links as $link)
            <a href="{{ $link['href'] }}" @click="close()" class="font-display text-3xl font-medium">{{ $link['label'] }}</a>
        @endforeach
        <a href="{{ route('admin.dashboard') }}" @click="close()" class="font-display text-3xl font-medium text-sub">Admin</a>
        <button type="button" @click="toggleTheme()" class="mt-4 flex w-fit items-center gap-2.5 rounded-full bg-white/10 px-3 py-2">
            <span class="size-[21px] rounded-full" :class="theme === 'dark' ? 'bg-white' : 'border-2 border-white'"></span>
            <span class="font-display text-xl leading-none font-bold tracking-[-0.04em]" x-text="theme === 'dark' ? 'DARK' : 'LIGHT'">DARK</span>
        </button>
    </nav>
</header>
