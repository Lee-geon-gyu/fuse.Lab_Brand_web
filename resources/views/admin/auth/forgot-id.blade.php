{{-- 관리자 ID 찾기: 가입한 이메일로 ID 안내 메일 발송 --}}
@extends('layouts.admin-auth')

@section('title', 'ID 찾기')
@section('headline1', 'Find your')
@section('headline2', 'ID')
@section('tagline', 'We will send it by mail.')

@section('content')
    <div class="flex flex-col gap-3">
        <p class="font-mono text-xs tracking-[1px] text-muted">03 / FIND ID</p>
        <div class="flex flex-wrap items-baseline gap-x-3.5">
            <h1 class="font-display text-5xl font-semibold tracking-[-1.5px] text-white lg:text-[56px]">Find ID</h1>
            <p class="font-serif text-[22px] text-sub italic">Forgot your ID?</p>
        </div>
    </div>

    @include('admin.auth._status')

    <form method="post" action="{{ route('admin.id.email') }}" class="flex flex-col gap-8">
        @csrf
        <x-admin.input label="가입한 이메일" name="email" type="email" placeholder="manager@fuselab.kr" autocomplete="email" autofocus required
            hint="가입할 때 입력한 이메일로 ID 를 보내 드립니다" />
        <x-admin.button size="lg" class="w-full">ID 안내 메일 받기</x-admin.button>
    </form>

    <p class="flex gap-2 text-sm">
        <a href="{{ route('admin.login') }}" class="font-medium text-white underline underline-offset-2">← 로그인으로 돌아가기</a>
    </p>
@endsection
