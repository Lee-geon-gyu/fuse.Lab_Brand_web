{{-- 관리자 비밀번호 재설정: 메일 링크로 들어와 새 비밀번호 입력 --}}
@extends('layouts.admin-auth')

@section('title', '비밀번호 재설정')
@section('headline1', 'Reset')
@section('headline2', 'password')
@section('tagline', 'Choose a new one.')

@section('content')
    <div class="flex flex-col gap-3">
        <p class="font-mono text-xs tracking-[1px] text-muted">03 / RESET</p>
        <div class="flex flex-wrap items-baseline gap-x-3.5">
            <h1 class="font-display text-5xl font-semibold tracking-[-1.5px] text-white lg:text-[56px]">New password</h1>
        </div>
    </div>

    <form method="post" action="{{ route('admin.password.update') }}" class="flex flex-col gap-8">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="flex flex-col gap-6">
            <x-admin.input label="이메일(ID)" name="email" type="email" :value="$email" autocomplete="username" required />
            <x-admin.input label="새 비밀번호" name="password" type="password" placeholder="영문+숫자 8자 이상" autocomplete="new-password" autofocus required />
            <x-admin.input label="새 비밀번호 확인" name="password_confirmation" type="password" autocomplete="new-password" required />
        </div>
        <x-admin.button size="lg" class="w-full">비밀번호 변경</x-admin.button>
    </form>

    <p class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
        <a href="{{ route('admin.password.request') }}" class="font-medium text-white underline underline-offset-2">비밀번호 찾기 다시 하기</a>
        <a href="{{ route('admin.login') }}" class="text-sub hover:text-white">← 로그인으로 돌아가기</a>
    </p>
@endsection
