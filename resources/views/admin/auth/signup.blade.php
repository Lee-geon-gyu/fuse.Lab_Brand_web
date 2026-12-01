{{-- 관리자 회원가입 (Figma Admin — 회원가입 333:16720). 운영자에게 받은 승인 코드를 입력하면 바로 사용 가능 --}}
@extends('layouts.admin-auth')

@section('title', '회원가입')
@section('headline1', 'Join the')
@section('headline2', 'team')
@section('tagline', 'Approval code required.')

@section('content')
    <div class="flex flex-col gap-3">
        <p class="font-mono text-xs tracking-[1px] text-muted">02 / SIGN UP</p>
        <div class="flex flex-wrap items-baseline gap-x-3.5">
            <h1 class="font-display text-5xl font-semibold tracking-[-1.5px] text-white lg:text-[56px]">Sign up</h1>
            <p class="font-serif text-[22px] text-sub italic">New admin account.</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.signup.store') }}" class="flex flex-col gap-8"
        x-data="idCheck(@js(route('admin.signup.id-check')), @js(old('login_id', '')))">
        @csrf
        <div class="flex flex-col gap-6">
            <x-admin.input label="승인 코드" name="approval_code" placeholder="승인 코드를 입력해 주세요" autocomplete="off" required hint="운영자에게 받은 승인 코드를 입력하세요" />
            <div class="flex items-start gap-3">
                <x-admin.input class="min-w-0 flex-1" label="ID" name="login_id" placeholder="fuse_manager" autocomplete="username" autocapitalize="none" spellcheck="false" required
                    hint="영문·숫자·밑줄(_) 4~30자" x-model="loginId" @input="reset()">
                    <p x-show="message" x-cloak x-text="message" role="status" class="text-[13px] tracking-[-0.26px]" :class="available ? 'text-accent' : 'text-danger'"></p>
                </x-admin.input>
                <x-admin.button variant="outline" type="button" class="mt-[30px] h-[52px] !px-5 lg:!px-7" @click="check()" ::disabled="checking">중복확인</x-admin.button>
            </div>
            <x-admin.input label="비밀번호" name="password" type="password" placeholder="영문+숫자 8자 이상" autocomplete="new-password" required />
            <x-admin.input label="비밀번호 확인" name="password_confirmation" type="password" placeholder="비밀번호를 한 번 더 입력해 주세요" autocomplete="new-password" required />
            <x-admin.input label="이름" name="name" placeholder="이름을 입력해 주세요" autocomplete="name" required />
            <x-admin.input label="이메일" name="email" type="email" placeholder="manager@fuselab.kr" autocomplete="email" required hint="ID 찾기 · 비밀번호 재설정 메일을 받을 주소" />
        </div>

        <x-admin.button class="w-full">회원가입</x-admin.button>
    </form>

    <p class="flex gap-2 text-sm">
        <span class="text-muted">이미 계정이 있나요?</span>
        <a href="{{ route('admin.login') }}" class="font-medium text-white underline underline-offset-2">로그인 →</a>
    </p>
@endsection
