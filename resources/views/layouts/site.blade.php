{{--
    사용자 사이트 공통 레이아웃
    - @section('title'), @section('content'), @push('head'), @push('scripts')
    - $page (App\Models\Page, 선택): 서브페이지 관리에서 붙인 CSS·JS 를 함께 출력. 기존(Blade) 페이지의 HTML 블록은 본문 바로 아래에 출력
    - @section('header', '') 로 헤더를, @section('footer', '') 로 푸터를 뺄 수 있음
--}}
<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title') @yield('title') — fuse.lab @else fuse.lab — Ideas into working products. @endif</title>
    <meta name="description" content="@yield('description', '아이디어를 작동하는 제품으로. 브랜드 웹사이트·UI/UX·MVP 개발 스튜디오 fuse.lab')">
    <meta property="og:title" content="@yield('title', 'fuse.lab')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @vite(['resources/css/app.css', $viteEntry ?? 'resources/js/site.js'])
    @stack('head')
    @isset($page)
        @if ($page->css)
            <style>{!! $page->css !!}</style>
        @endif
    @endisset
</head>
<body class="@yield('body-class')">
    <x-skip-link />
    @section('header')
        <x-site.header />
    @show

    <main id="content" tabindex="-1">
        @yield('content')
    </main>
    @isset($page)
        @if ($page->kind === 'blade' && filled($page->html))
            <div class="page-html-block">{!! $page->html !!}</div>
        @endif
    @endisset

    @section('footer')
        <x-site.footer />
    @show

    @includeIf('site.partials.chatbot')
    @stack('scripts')
    @isset($page)
        @if ($page->js)
            <script>{!! $page->js !!}</script>
        @endif
    @endisset
</body>
</html>
