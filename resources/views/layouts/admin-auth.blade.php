{{--
    관리자 로그인·회원가입·비밀번호 재설정 레이아웃 (Figma Admin — 로그인 / 회원가입)
    - 왼쪽 브랜드 영역(화면에 고정, 오른쪽만 스크롤): @section('headline1') · ('headline2') 큰 글자(끝에 보라 점), @section('tagline')
    - 오른쪽 폼 영역: @section('content'). 좁은 화면에서는 위아래로 쌓임
--}}
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', '관리자') — fuse.lab admin</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @stack('head')
</head>
<body class="admin font-kr">
    <div class="flex min-h-screen flex-col bg-black lg:flex-row">
        <section class="flex min-w-0 flex-col justify-between gap-16 px-6 py-8 lg:min-h-svh lg:basis-[54.1%] lg:px-20 lg:py-14 lg:[@media(min-height:680px)]:sticky lg:[@media(min-height:680px)]:top-0 lg:[@media(min-height:680px)]:h-svh lg:[@media(min-height:680px)]:self-start" aria-label="fuse.lab 관리자">
            <a href="{{ route('admin.login') }}" class="flex items-baseline gap-2.5 whitespace-nowrap">
                <span class="font-display text-[28px] font-semibold tracking-[-0.5px] text-white">fuse.lab</span>
                <span class="font-mono text-[11px] font-medium tracking-[1px] text-accent">ADMIN</span>
            </a>

            <div class="flex flex-col gap-6">
                <p class="font-display text-[64px] leading-[0.944] font-semibold tracking-[-0.042em] text-white sm:text-[96px] lg:text-[clamp(64px,7.5vw,144px)]">
                    @yield('headline1')<br>@yield('headline2')<span class="text-accent">.</span>
                </p>
                <p class="font-serif text-xl text-sub italic lg:text-[28px]">@yield('tagline')</p>
            </div>

            <div class="hidden gap-8 text-xs text-muted lg:flex">
                <p class="font-mono">© 2026 fuse.lab</p>
                <p>관리자 전용 페이지입니다</p>
            </div>
        </section>

        <section class="flex min-w-0 items-center justify-center border-t border-line px-6 py-14 lg:flex-1 lg:border-t-0 lg:border-l lg:py-20">
            <div class="flex w-full max-w-[520px] flex-col gap-8">
                @yield('content')
            </div>
        </section>
    </div>
    @stack('scripts')
</body>
</html>
