{{-- 메인 (Figma `최종` 333:11401) --}}
@extends('layouts.site')

@section('description', slot_value('home.meta.description', '아이디어를 작동하는 제품으로. 브랜드 웹사이트·UI/UX·MVP 개발 스튜디오 fuse.lab'))

@push('head')
    {{-- 로더는 세션당 한 번: 이미 봤다면 has-loader 를 붙이지 않아 깜빡임 없이 건너뜀 --}}
    <script>
        try { if (!sessionStorage.getItem('fuselab-loader')) document.documentElement.classList.add('has-loader'); } catch (e) {}
    </script>
@endpush

@section('content')
    <div class="home" x-data="homePage">
        @include('site.partials.loader')
        @include('site.home.partials.hero')
        @include('site.home.partials.slogan')
        @include('site.home.partials.portfolio', ['portfolios' => $portfolios])
        @include('site.home.partials.process')
        @include('site.home.partials.service')
        @include('site.home.partials.tech')
        @include('site.home.partials.team')
        @include('site.home.partials.guideline')
        @include('site.home.partials.dither')
        @include('site.home.partials.contact')
    </div>
@endsection
