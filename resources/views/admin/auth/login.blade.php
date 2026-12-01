{{-- 관리자 로그인 (Figma Admin — 로그인 333:16687) --}}
@extends('layouts.admin-auth')

@section('title', '로그인')
@section('headline1', 'Admin')
@section('headline2', 'Console')
@section('tagline', 'Run the studio from one place.')

@section('content')
    <div class="flex flex-col gap-3">
        <p class="font-mono text-xs tracking-[1px] text-muted">01 / LOGIN</p>
        <div class="flex flex-wrap items-baseline gap-x-3.5">
            <h1 class="font-display text-5xl font-semibold tracking-[-1.5px] text-white lg:text-[56px]">Login</h1>
            <p class="font-serif text-[22px] text-sub italic">Welcome back.</p>
        </div>
    </div>

    @include('admin.auth._status')

    <form method="post" action="{{ route('admin.login.store') }}" class="flex flex-col gap-8">
        @csrf
        <div class="flex flex-col gap-6">
            <x-admin.input label="이메일(ID)" name="email" placeholder="admin" autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required :mark="false" />
            <x-admin.input label="비밀번호" name="password" type="password" placeholder="••••••••" autocomplete="current-password" required :mark="false" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-sub">
                <input type="checkbox" name="remember" value="1" class="peer sr-only" @checked($errors->any() ? old('remember') : true)>
                <span class="relative flex size-5 shrink-0 items-center justify-center rounded-[4px] border border-white/30 peer-checked:border-accent peer-checked:bg-accent peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent [&>img]:hidden peer-checked:[&>img]:block">
                    <img src="{{ asset('images/admin/check.svg') }}" alt="" width="14" height="14" class="size-3.5">
                </span>
                로그인 상태 유지
            </label>
            <p class="flex items-center gap-3 text-sm whitespace-nowrap text-sub">
                <a href="{{ route('admin.id.request') }}" class="hover:text-white">ID 찾기</a>
                <span aria-hidden="true" class="text-line-strong">·</span>
                <a href="{{ route('admin.password.request') }}" class="hover:text-white">비밀번호 찾기</a>
            </p>
        </div>

        <x-admin.button class="w-full">로그인</x-admin.button>
    </form>

    <p class="flex gap-2 text-sm">
        <span class="text-muted">관리자 계정이 없나요?</span>
        <a href="{{ route('admin.signup') }}" class="font-medium text-white underline underline-offset-2">회원가입 →</a>
    </p>
@endsection
