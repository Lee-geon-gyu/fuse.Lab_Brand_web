{{-- 오류 화면 공통. DB·세션이 망가진 상황에서도 떠야 하므로 레이아웃·슬롯·Vite 를 쓰지 않음 --}}
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') — fuse.lab</title>
    <style>
        html, body { margin: 0; height: 100%; background: #000; color: #fff; font-family: 'Pretendard Variable', Pretendard, system-ui, sans-serif; }
        main { min-height: 100%; display: flex; flex-direction: column; justify-content: center; gap: 24px; padding: 40px 24px; box-sizing: border-box; max-width: 960px; margin: 0 auto; }
        .code { font: 600 clamp(96px, 20vw, 220px)/0.9 'Inter', system-ui, sans-serif; letter-spacing: -0.04em; margin: 0; }
        .code span { color: #8b5cff; }
        p { margin: 0; color: #a3a3a3; font-size: 18px; line-height: 1.6; }
        a { color: #fff; text-underline-offset: 4px; }
        .links { display: flex; flex-wrap: wrap; gap: 12px 28px; }
    </style>
</head>
<body>
    <main>
        <h1 class="code">@yield('code')<span>.</span></h1>
        <p>@yield('message')</p>
        @php
            [$home, $homeLabel] = match (true) {
                request()->is('admin', 'admin/*') => [url('/admin'), '대시보드로'],
                request()->is('my', 'my/*') => [url('/my'), '마이페이지로'],
                default => [url('/'), 'fuse.lab 홈으로'],
            };
        @endphp
        <p class="links">
            <a href="{{ $home }}">{{ $homeLabel }} →</a>
            <a href="{{ $home }}" onclick="if (history.length > 1) { history.back(); return false; }">이전 화면으로</a>
        </p>
    </main>
</body>
</html>
