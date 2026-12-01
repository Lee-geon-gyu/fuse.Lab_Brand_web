<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Services\Pages\SlotSynchronizer;
use Illuminate\Database\Seeder;

/**
 * 코드에 있는 화면(Blade)을 서브페이지로 등록하고 소스의 slot() 문구를 읽어 들임.
 * key 는 문구 키 앞부분과 같아야 함 (portfolio → portfolio.hero.title). 다시 실행해도 관리자가 바꾼 제목·CSS·JS·문구는 그대로 둠
 */
class PageSeeder extends Seeder
{
    /** key => [제목, 편집 화면 제목, 주소, 대표 뷰(이름 또는 폴더)] */
    private const BLADE_PAGES = [
        'home' => ['메인', 'Home', '/', 'site.home'],
        'portfolio' => ['포트폴리오 목록', 'Portfolio list', '/portfolio', 'site.portfolio.index'],
        'portfolio-detail' => ['포트폴리오 상세', 'Portfolio detail', '/portfolio/{portfolio}', 'site.portfolio.show'],
        'footer' => ['푸터 (공통)', 'Footer', '/#footer', 'components.site.footer'],
    ];

    public function run(): void
    {
        foreach (self::BLADE_PAGES as $key => [$title, $heading, $path, $view]) {
            $page = Page::query()->firstOrNew(['key' => $key]);
            $isNew = ! $page->exists;

            $page->fill(['kind' => 'blade', 'path' => $path, 'view' => $view]);

            if ($isNew) {
                $page->fill(['title' => $title, 'meta' => ['heading' => $heading], 'is_published' => true]);
            }

            $page->save();
        }

        app(SlotSynchronizer::class)->syncAll();
    }
}
