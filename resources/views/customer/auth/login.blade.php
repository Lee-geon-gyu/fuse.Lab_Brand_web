{{-- 고객 로그인 (Figma 333:16249) --}}
@extends('layouts.customer-auth')

@section('title', '로그인')
@section('caption', slot('login.visual.caption', '아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.'))

@section('customer')
    @php
        $remember = session()->hasOldInput() ? (bool) old('remember') : true;
    @endphp

    <x-customer.auth-heading :title="slot('login.title', 'Log in')" :tagline="slot('login.tagline', 'Welcome back.')"
        :lead="slot('login.lead', '진행 중인 프로젝트의 단계와 일정을 확인하세요.')" />

    @if (session('status'))
        <p class="mb-8 rounded-[10px] border border-line-strong px-4 py-3 text-sm leading-[1.2] text-white" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="flex flex-col gap-7">
            <x-customer.input name="email" type="email" label="이메일" placeholder="의뢰 시 등록한 이메일" autocomplete="username" />
            <x-customer.input name="password" type="password" label="비밀번호" placeholder="비밀번호를 입력하세요" autocomplete="current-password" />
        </div>

        <div class="flex items-center justify-between gap-4 pt-6 pb-7">
            <x-customer.checkbox name="remember" :checked="$remember" gap="gap-2.5" class="text-sm tracking-[-0.28px] text-sub">로그인 상태 유지</x-customer.checkbox>
            <a href="{{ route('password.request') }}" class="text-sm tracking-[-0.28px] whitespace-nowrap text-sub underline decoration-from-font transition-colors hover:text-white">비밀번호 찾기</a>
        </div>

        <x-customer.button type="submit" class="w-full">로그인</x-customer.button>
    </form>

    <x-customer.social-buttons :providers="$socialProviders" mode="login" />

    <p class="flex items-center gap-2.5 pt-10 text-sm leading-[1.2] tracking-[-0.28px]">
        <span class="text-sub">아직 계정이 없으신가요?</span>
        <a href="{{ route('register') }}" class="font-medium text-white underline decoration-from-font">회원가입 →</a>
    </p>
@endsection
