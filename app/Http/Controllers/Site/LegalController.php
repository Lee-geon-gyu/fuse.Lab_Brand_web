<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** 이용약관 · 개인정보 수집·이용 (본문은 회원가입 약관 창과 같은 컴포넌트) */
class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('site.pages.legal', ['type' => 'privacy', 'title' => '개인정보 수집 · 이용']);
    }

    public function terms(): View
    {
        return view('site.pages.legal', ['type' => 'terms', 'title' => '이용약관']);
    }
}
