{{-- 비밀번호 찾기: 재설정 링크를 메일로 받음 (로그인 화면 스타일 재사용) --}}
@extends('layouts.customer-auth')

@section('title', '비밀번호 찾기')
@section('caption', slot('login.visual.caption', '아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.'))

@section('customer')
    <x-customer.auth-heading title="Reset" tagline="Forgot your password?" lead="가입한 이메일로 비밀번호를 새로 정하는 링크를 보내 드립니다." />

    @if (session('status'))
        <p class="mb-8 rounded-[10px] border border-line-strong px-4 py-3 text-sm leading-[1.2] text-white" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-customer.input name="email" type="email" label="이메일" placeholder="가입한 이메일" autocomplete="username" required autofocus />
        <div class="pt-8">
            <x-customer.button type="submit" class="w-full">재설정 링크 보내기</x-customer.button>
        </div>
    </form>

    <p class="pt-10 text-sm tracking-[-0.28px]">
        <a href="{{ route('login') }}" class="font-medium text-white underline underline-offset-2">← 로그인으로 돌아가기</a>
    </p>
@endsection
