<?php

/*
 * 서브페이지 관리 (관리자 > 서브페이지) 설정
 */
return [

    /*
    | Blade 소스 직접 편집 (편집 화면의 '소스' 탭)
    | 관리자 계정이 서버의 Blade 파일을 바로 고치는 기능이므로 운영 기본은 false 권장.
    | 켜더라도 source_edit_environments 에 든 APP_ENV 에서만 동작함
    */
    'source_edit' => (bool) env('SUBPAGE_SOURCE_EDIT', false),

    // 소스 편집을 허용할 APP_ENV (쉼표 구분). 운영 서버에서 직접 고쳐야 하면 production 을 추가
    'source_edit_environments' => array_filter(array_map('trim', explode(',', (string) env('SUBPAGE_SOURCE_ENVIRONMENTS', 'local,testing')))),

    // Blade 뷰 폴더. 소스 편집·문구 스캔은 이 폴더 아래 파일만 다룸
    'views_path' => resource_path('views'),

    // 문구(slot) 를 찾을 폴더 (views_path 기준). 키 앞부분(페이지 키)이 같은 문구만 그 페이지에 모음
    'scan_dirs' => ['site', 'components/site'],

    // 소스 편집 때 파일별로 남길 백업 개수
    'revision_keep' => 20,

    // HTML·CSS·JS·소스 입력 최대 길이(바이트)
    'code_max' => 200000,

];
