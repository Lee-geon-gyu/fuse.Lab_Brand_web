{{-- 연결된 프로젝트가 없는 고객의 마이페이지 --}}
@extends('layouts.customer', ['active' => 'project'])

@section('title', '마이페이지')

@section('customer')
    @if (session('status'))
        <p class="mx-5 mt-8 rounded-[10px] border border-line-strong px-4 py-3 text-sm leading-[1.5] text-white md:mx-10 xl:mx-30" role="status">{{ session('status') }}</p>
    @endif

    <section class="px-5 pt-12 pb-20 md:px-10 xl:px-30 xl:pt-[72px]">
        <p class="font-mono text-[13px] text-muted">00 / 00</p>
        <h1 class="pt-3.5 text-[28px] leading-[1.2] font-bold tracking-[-1.32px] md:text-[36px] xl:text-[44px]">{{ slot('my.empty.title', '아직 연결된 프로젝트가 없습니다.') }}</h1>
        <p class="pt-3.5 text-lg leading-[1.6] tracking-[-0.36px] text-sub xl:text-xl">{{ slot('my.empty.lead', '의뢰 시 등록한 이메일로 가입하면 진행 중인 프로젝트가 이곳에 연결됩니다. 다른 이메일로 의뢰하셨다면 문의로 알려 주세요.') }}</p>
        <div class="pt-8">
            <x-customer.button :href="route('home').'#contact'">프로젝트 문의하기 →</x-customer.button>
        </div>
    </section>

    <section class="border-t border-line px-5 pt-[100px] pb-[110px] md:px-10 xl:px-30">
        <div class="max-w-[405px]">
            @include('customer.portal.partials.account')
        </div>
    </section>
@endsection
