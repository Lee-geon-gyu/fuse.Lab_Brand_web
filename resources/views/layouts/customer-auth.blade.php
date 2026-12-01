{{--
    고객 로그인 · 회원가입 · 비밀번호 찾기 레이아웃 (Figma 333:16249 / 333:16285)
    - 왼쪽 큰 이미지(From Idea to System.) + 오른쪽 폼. 모바일은 이미지가 위 배너로 줄어듦
    - 화면은 @section('caption') 에 이미지 아래 보조 문구, @section('customer') 에 폼
--}}
@extends('layouts.site', ['viteEntry' => 'resources/js/customer.js'])

@section('body-class', 'bg-black')
@section('footer', '')

@section('content')
    <div class="flex min-h-svh flex-col pt-20 lg:flex-row" x-data="authPage">
        <div data-auth-visual class="relative flex min-h-60 shrink-0 flex-col justify-end gap-3 overflow-hidden px-5 pt-16 pb-8 lg:min-h-0 lg:w-1/2 lg:gap-4 lg:pt-16 lg:pr-16 lg:pb-[72px] lg:pl-[clamp(40px,6.25vw,120px)]">
            <img src="{{ asset('images/customer/auth-visual.png') }}" alt="" width="816" height="816" fetchpriority="high"
                class="pointer-events-none absolute inset-0 size-full object-cover">
            <div class="absolute inset-0 bg-linear-to-b from-transparent from-35% to-black/85"></div>
            <p class="relative font-serif text-3xl leading-[1.2] italic lg:text-[44px]">{{ slot('auth.visual.title', 'From Idea to System.') }}</p>
            <p class="relative text-base leading-[1.2] tracking-[-0.32px] text-[#d4d4d4]">@yield('caption')</p>
        </div>

        <div class="flex-1 px-5 pt-10 pb-16 lg:pt-[120px] lg:pr-10 lg:pb-16 lg:pl-[clamp(40px,7.9vw,152px)]">
            <div class="w-full max-w-[547px]" data-auth-form>
                @yield('customer')
            </div>
        </div>
    </div>
@endsection
