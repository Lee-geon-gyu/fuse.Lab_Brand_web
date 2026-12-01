{{--
    고객 확인 화면 전용 전체 화면 레이아웃 (A 문서 확인 · B 화면 리뷰 · C 최종 검수 · D 유지보수)
    - layouts.site 를 쓰지 않음. 상단 ReviewBar(고정 72px) · 본문 · 오른쪽 패널을 화면 높이에 꽉 채우고 각 칸이 따로 스크롤
    - 좁은 화면(lg 미만)에서는 칸을 세로로 쌓고 문서 전체가 스크롤
    - @section('title'), @section('content') (content 안에서 <x-customer.review-bar> 와 본문을 그림)
--}}
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title', '확인') — fuse.lab</title>
    @vite(['resources/css/app.css', 'resources/js/customer.js'])
    @stack('head')
</head>
<body class="flex h-dvh flex-col overflow-hidden bg-black font-kr text-white max-lg:h-auto max-lg:min-h-dvh max-lg:overflow-visible">
    @yield('content')
    @stack('scripts')
</body>
</html>
