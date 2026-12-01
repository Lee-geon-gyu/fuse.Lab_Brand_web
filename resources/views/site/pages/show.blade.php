{{-- 관리자가 만든 서브페이지 (관리자 > 서브페이지). HTML·CSS·JS 는 관리자가 입력한 그대로 출력 ($page 의 css·js 는 layouts.site 가 붙임) --}}
@extends('layouts.site')

@section('title', data_get($page->meta, 'seo_title') ?: $page->title)
@section('description', data_get($page->meta, 'seo_description') ?: '아이디어를 작동하는 제품으로. 브랜드 웹사이트·UI/UX·MVP 개발 스튜디오 fuse.lab')
@section('body-class', 'page-custom')

@section('content')
    @unless ($page->is_published)
        <p class="page-preview" role="status">비공개 페이지입니다. 관리자에게만 보입니다.</p>
    @endunless
    <div class="page-custom__body">{!! $page->html !!}</div>
@endsection
