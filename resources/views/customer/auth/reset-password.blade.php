{{-- 비밀번호 재설정 (메일 링크로 진입) --}}
@extends('layouts.customer-auth')

@section('title', '비밀번호 재설정')
@section('caption', slot('login.visual.caption', '아이디어에서 끝나지 않고, 실제로 작동하는 구조까지 만듭니다.'))

@section('customer')
    <x-customer.auth-heading title="New password" tagline="Set it once." lead="새 비밀번호를 정하면 바로 로그인할 수 있습니다." />

    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="flex flex-col gap-7">
            <x-customer.input name="email" type="email" label="이메일" :value="$email" autocomplete="username" readonly required />
            <x-customer.input name="password" type="password" label="새 비밀번호" autocomplete="new-password"
                helper="영문 · 숫자 · 특수문자 포함 8자 이상" required autofocus />
            <x-customer.input name="password_confirmation" type="password" label="새 비밀번호 확인" autocomplete="new-password" required />
        </div>
        @error('email')
            <p class="pt-4 text-sm"><a href="{{ route('password.request') }}" class="font-medium text-white underline underline-offset-2">비밀번호 찾기 다시 하기 →</a></p>
        @enderror
        <div class="pt-8">
            <x-customer.button type="submit" class="w-full">비밀번호 변경</x-customer.button>
        </div>
    </form>
@endsection
