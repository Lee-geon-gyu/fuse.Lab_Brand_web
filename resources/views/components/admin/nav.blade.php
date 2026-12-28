{{-- 관리자 왼쪽 메뉴 (Figma Admin/Nav 280×1080). 메뉴 추가 시 $items 에 라우트 이름과 강조 패턴을 적음. lg 미만에서는 위쪽 막대 + 펼침 메뉴 --}}
@php
    $items = [
        ['label' => '대시보드', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard'],
        ['label' => '견적문의', 'route' => 'admin.inquiries.index', 'match' => 'admin.inquiries.*'],
        ['label' => '게시판', 'route' => 'admin.posts.index', 'match' => ['admin.posts.*', 'admin.portfolios.*']],
        ['label' => '게시판 관리', 'route' => 'admin.boards.index', 'match' => 'admin.boards.*'],
        ['label' => '서브페이지 관리', 'route' => 'admin.pages.index', 'match' => 'admin.pages.*'],
        ['label' => '고객 프로젝트', 'route' => 'admin.projects.index', 'match' => 'admin.projects.*'],
        ['label' => '챗봇 설정', 'route' => 'admin.chatbot.edit', 'match' => 'admin.chatbot.*'],
        ['label' => '관리자 계정', 'route' => 'admin.accounts.index', 'match' => 'admin.accounts.*'],
    ];
    $user = auth()->user();
@endphp
<aside class="sticky top-0 hidden h-screen w-[280px] shrink-0 flex-col gap-14 border-r border-line bg-black px-8 py-10 lg:flex">
    <a href="{{ route('admin.dashboard') }}" class="flex items-baseline gap-2.5 whitespace-nowrap">
        <span class="font-display text-[28px] font-semibold tracking-[-0.5px] text-white">fuse.lab</span>
        <span class="font-mono text-[11px] font-medium tracking-[1px] text-accent">ADMIN</span>
    </a>

    <nav class="flex flex-col gap-1" aria-label="관리자 메뉴">
        @foreach ($items as $item)
            @continue(! Route::has($item['route']))
            <x-admin.nav-item :href="route($item['route'])" :active="request()->routeIs(...(array) $item['match'])">{{ $item['label'] }}</x-admin.nav-item>
        @endforeach
    </nav>

    <div class="flex-1"></div>

    <div class="flex flex-col gap-3.5 border-t border-line pt-6 whitespace-nowrap">
        <p class="text-sm font-medium text-white">{{ $user?->name }} 님</p>
        <p class="font-mono text-xs text-muted">{{ $user?->login_id ?? $user?->email }}</p>
        <div class="flex gap-4 text-[13px] text-sub">
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="hover:text-white">사이트 보기 ↗</a>
            @if (Route::has('admin.logout'))
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="hover:text-white">로그아웃</button>
                </form>
            @endif
        </div>
    </div>
</aside>

{{-- 좁은 화면: 위쪽 막대 --}}
<div x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.menu.focus() }" class="sticky top-0 z-30 border-b border-line bg-black lg:hidden">
    <div class="flex h-14 items-center justify-between px-5">
        <a href="{{ route('admin.dashboard') }}" class="flex items-baseline gap-2 whitespace-nowrap">
            <span class="font-display text-2xl font-semibold tracking-[-0.5px] text-white">fuse.lab</span>
            <span class="font-mono text-[10px] font-medium tracking-[1px] text-accent">ADMIN</span>
        </a>
        <button type="button" class="px-2 py-1 text-sm text-sub hover:text-white" x-ref="menu" :aria-expanded="open" aria-controls="admin-menu-mobile" @click="open = ! open" x-text="open ? '닫기 ×' : '메뉴 ≡'">메뉴 ≡</button>
    </div>
    <div id="admin-menu-mobile" x-show="open" x-cloak class="flex flex-col gap-1 border-t border-line px-5 pt-2 pb-5">
        @foreach ($items as $item)
            @continue(! Route::has($item['route']))
            <x-admin.nav-item :href="route($item['route'])" :active="request()->routeIs(...(array) $item['match'])" class="w-full">{{ $item['label'] }}</x-admin.nav-item>
        @endforeach
        <div class="mt-3 flex items-center gap-4 border-t border-line pt-4 text-[13px] text-sub">
            <span class="min-w-0 flex-1 truncate">{{ $user?->name }} 님</span>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="hover:text-white">사이트 보기 ↗</a>
            @if (Route::has('admin.logout'))
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="hover:text-white">로그아웃</button>
                </form>
            @endif
        </div>
    </div>
</div>
