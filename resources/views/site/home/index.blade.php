{{-- 메인 (Figma `최종` 333:11401) --}}
@extends('layouts.site')

@section('description', slot_value('home.meta.description', '아이디어를 작동하는 제품으로. 브랜드 웹사이트·UI/UX·MVP 개발 스튜디오 fuse.lab'))

@push('head')
    @include('site.home.partials.loader-gate')
@endpush

@section('content')
    <div class="home" x-data="homeStage">
        @include('site.home.partials.loader')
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
