{{-- 관리자 비밀번호 찾기: 이메일로 재설정 링크 발송 --}}
@extends('layouts.admin-auth')

@section('title', '비밀번호 찾기')
@section('headline1', 'Forgot')
@section('headline2', 'password')
@section('tagline', 'We will send you a link.')

@section('content')
    <div class="flex flex-col gap-3">
        <p class="font-mono text-xs tracking-[1px] text-muted">03 / RESET</p>
        <div class="flex flex-wrap items-baseline gap-x-3.5">
            <h1 class="font-display text-5xl font-semibold tracking-[-1.5px] text-white lg:text-[56px]">Reset</h1>
            <p class="font-serif text-[22px] text-sub italic">Forgot your password?</p>
        </div>
    </div>

    @include('admin.auth._status')

    <form method="post" action="{{ route('admin.password.email') }}" class="flex flex-col gap-8">
        @csrf
        <x-admin.input label="가입한 이메일" name="email" type="email" placeholder="manager@fuselab.kr" autocomplete="email" autofocus required :mark="false"
            hint="가입한 이메일로 비밀번호 재설정 링크를 보내 드립니다" />
        <x-admin.button size="lg" class="w-full">재설정 메일 받기</x-admin.button>
    </form>

    <p class="flex gap-2 text-sm">
        <a href="{{ route('admin.login') }}" class="font-medium text-white underline underline-offset-2">← 로그인으로 돌아가기</a>
    </p>
@endsection
