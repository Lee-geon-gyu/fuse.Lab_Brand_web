{{--
    고객 포털 레이아웃 (마이페이지 · 계정 설정). layouts.site 에 고객 서브내비를 붙임
    - 화면은 @extends('layouts.customer', ['active' => 'project'|'account']) 후 @section('customer') 에 본문
    - 고객 포털 JS(고객 진입점)를 씀. 국문 글꼴은 Noto Sans KR
--}}
@extends('layouts.site', ['viteEntry' => 'resources/js/customer.js'])

@section('body-class', 'bg-black [&_.site-header]:bg-black')

@section('content')
    <div class="pt-20 font-kr">
        <x-customer.subnav :active="$active ?? 'project'" />
        @yield('customer')
    </div>
@endsection
