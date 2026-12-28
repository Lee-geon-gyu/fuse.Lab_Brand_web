{{--
    관리자 콘솔 레이아웃 (Figma Admin/Nav + 본문)
    - @section('title'), @section('content'), @push('scripts')
    - 현재 메뉴 강조는 라우트 이름 앞부분으로 판단 (components/admin/nav)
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
    <x-skip-link />
    <div class="flex min-h-screen flex-col lg:flex-row">
        <x-admin.nav />
        <main id="content" tabindex="-1" class="min-w-0 flex-1 px-5 py-8 lg:px-20 lg:pt-16 lg:pb-24">
            <div class="mx-auto max-w-[1480px]">
                @if (session('status'))
                    <p role="status" class="mb-6 border border-line bg-surface-2 px-4 py-3 text-sm text-white">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p role="alert" class="mb-6 border border-danger/60 bg-surface-2 px-4 py-3 text-sm text-danger">{{ session('error') }}</p>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>
