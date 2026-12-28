{{-- 이용약관 · 개인정보 수집·이용 (/terms, /privacy) --}}
@extends('layouts.site')

@section('title', $title)

@section('content')
    <article class="mx-auto min-h-[70vh] w-full max-w-[760px] px-5 pt-36 pb-24 lg:pt-48">
        <h1 class="pb-8 text-3xl font-bold tracking-[-0.03em] lg:text-4xl">{{ $title }}</h1>
        <x-customer.terms-body :type="$type" />
    </article>
@endsection
