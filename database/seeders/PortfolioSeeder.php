<?php

namespace Database\Seeders;

use App\Enums\BoardType;
use App\Models\Board;
use App\Models\Portfolio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * 포트폴리오 게시판(portfolio · portfolio-sub)과 시안·이전 사이트 데이터.
 * 이미지는 database/seeders/assets/portfolio/<slug>/ 에 있고 public 디스크로 복사한다 (재실행해도 중복되지 않음).
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $main = Board::firstOrCreate(
            ['key' => 'portfolio'],
            ['name' => '포트폴리오-main', 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 1],
        );
        $sub = Board::firstOrCreate(
            ['key' => 'portfolio-sub'],
            ['name' => '포트폴리오-sub', 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 2],
        );

        foreach ($this->items() as $order => $item) {
            $slug = $item['slug'];
            $board = $item['main'] ? $main : $sub;
            unset($item['main']);

            $paths = [];
            foreach (['thumbnail' => 'thumb', 'hero' => 'hero', 'detail' => 'detail'] as $field => $name) {
                $paths[$field.'_path'] = $this->copyImage($slug, $name);
            }

            Portfolio::withTrashed()->updateOrCreate(
                ['slug' => $slug],
                $item + $paths + ['board_id' => $board->id, 'is_published' => true, 'sort_order' => $order + 1],
            );
        }
    }

    /** 시더 이미지를 public 디스크(portfolios/<slug>/)로 복사하고 저장 경로를 돌려준다 */
    private function copyImage(string $slug, string $name): ?string
    {
        $dir = database_path("seeders/assets/portfolio/{$slug}");

        foreach (['webp', 'jpg', 'png'] as $ext) {
            $source = "{$dir}/{$name}.{$ext}";
            if (File::exists($source)) {
                $target = "portfolios/{$slug}/{$name}.{$ext}";
                Storage::disk('public')->put($target, File::get($source));

                return $target;
            }
        }

        return null;
    }

    /** 목록 노출 순서대로 (Figma 첫 화면 6개 → 이전 사이트 항목) */
    private function items(): array
    {
        return [
            [
                'slug' => 'jw-pharma', 'main' => false,
                'title' => 'JW중외제약', 'project_name' => 'JW중외제약 웹 리디자인', 'client' => 'JW 중외제약',
                'type' => 'Web Redesign, UI/UX Design, Web Publishing',
                'period' => '2025.10 — 2025.12', 'categories' => ['UI/UX', 'FRONT'],
                'keywords' => ['웹리디자인', 'UIUX디자인', '웹퍼블리싱', '제약기업', '디자인시스템'],
                'subtitle' => 'pharma redesign.',
                'headline' => "건강한 내일을 선도하는\n중외제약의 개발 여정",
                'tagline' => 'Redesign, system & publishing.',
                'overview' => "JW중외제약은 기업의 핵심 정보와 연구 역량을 사용자가 쉽고 명확하게 이해할 수 있도록 리디자인한 프로젝트입니다.\n\n콘텐츠의 우선순위를 재정리하고, 직관적인 내비게이션과 일관된 디자인 시스템을 통해 정보 탐색의 편의성을 높였습니다.",
                'site_url' => 'https://lee-geon-gyu.github.io/JW_Redesign/', 'screen_caption' => 'Corporate site, desktop.',
            ],
            [
                'slug' => 'cj-oliveyoung', 'main' => false,
                'title' => 'CJ 올리브영', 'project_name' => 'CJ 올리브영 웹 리디자인', 'client' => 'CJ 올리브영',
                'type' => 'Web Redesign, UI/UX Design, Web Publishing',
                'period' => '2025.12 — 2026.02', 'categories' => ['UI/UX', 'FRONT'],
                'keywords' => ['웹리디자인', 'UIUX디자인', '웹퍼블리싱', '이커머스', '뷰티'],
                'subtitle' => 'beauty redesign.',
                'headline' => "당신의 아름다움을 위한\n가장 합리적인 선택",
                'tagline' => 'Redesign, browse & shop.',
                'overview' => "올리브영은 사용자가 원하는 상품과 정보를 쉽고 빠르게 탐색할 수 있도록 리디자인한 프로젝트입니다.\n\n기존의 복잡한 콘텐츠를 카테고리별로 재구성하고, 충분한 여백과 명확한 정보 위계를 통해 가독성을 높였습니다.",
                'site_url' => 'https://lee-geon-gyu.github.io/OY_Redesign/', 'screen_caption' => 'Main page, desktop.',
            ],
            [
                'slug' => 'kumu', 'main' => false,
                'title' => 'KUMU', 'project_name' => '애견카페 쿠무 웹 브랜딩', 'client' => 'Kumu',
                'type' => 'Branding, UI/UX Design, Responsive Web',
                'period' => '2025.10 — 2025.12', 'categories' => ['BRANDING', 'UI/UX'],
                'keywords' => ['웹디자인', 'UIUX디자인', '반응형웹', '애견카페', '브랜드아이덴티티', '웹사이트제작'],
                'subtitle' => 'coffee & Bakery.',
                'headline' => "사람과 반려견이\n함께 즐기는 브랜드 경험.",
                'tagline' => 'Brand, web & responsive.',
                'overview' => "쿠무는 사람과 반려견이 한 공간에서 식사와 디저트를 함께 즐기고, 특별한 추억을 만들어갈 수 있도록 기획한 반려동물 동반 카페·베이커리 웹 브랜딩 프로젝트입니다. 기존 반려동물 동반 카페가 SNS와 외부 플랫폼에 정보가 분산되어 있고, 브랜드의 이야기보다 장소와 이용 정보 중심으로 전달되는 점에 주목했습니다. 이를 개선하기 위해 메뉴 탐색부터 시즌 콘텐츠, 클래스와 이벤트, 매장 정보까지 하나의 웹사이트 안에서 자연스럽게 이어지는 사용자 흐름을 구성했습니다.\n\n따뜻한 브라운과 베이지 컬러, 부드러운 곡선과 여백을 활용해 쿠무만의 편안하고 친근한 이미지를 표현했으며, 스크롤을 따라 브랜드의 콘텐츠와 경험이 하나의 이야기처럼 이어지도록 구성했습니다. PC, 태블릿, 모바일에서도 동일한 브랜드 경험을 유지할 수 있도록 반응형 웹으로 설계했습니다.",
                'site_url' => 'https://tnfh23-web.github.io/kumu/', 'screen_caption' => 'Season page, desktop.',
            ],
            [
                'slug' => 'starscape-pool-villa', 'main' => false,
                'title' => '스타스케이프 풀빌라', 'project_name' => '스타스케이프 풀빌라 브랜드 웹사이트', 'client' => '스타스케이프 풀빌라',
                'type' => 'Branding, UI/UX Design, Responsive Web',
                'period' => '2026.03 — 2026.05', 'categories' => ['BRANDING', 'DETAIL'],
                'keywords' => ['풀빌라', '브랜드웹사이트', '반응형웹', '예약안내'],
                'subtitle' => 'pool villa stay.',
                'headline' => "STARSCAPE\nPOOL VILLA",
                'tagline' => 'Brand, stay & booking.',
                'overview' => "스타스케이프 풀빌라는 프라이빗 풀과 객실, 주변 풍경이 주는 휴식의 분위기를 웹사이트에 담은 프로젝트입니다.\n\n객실 소개와 시설 안내, 예약 정보를 한 흐름으로 정리하고 넓은 이미지와 여백으로 머무는 경험을 먼저 보여주도록 구성했습니다.",
                'site_url' => null, 'screen_caption' => 'Main page, desktop.',
            ],
            [
                'slug' => 'geonil-pharma', 'main' => false,
                'title' => '건일제약', 'project_name' => '건일제약 기업 웹사이트', 'client' => '건일제약',
                'type' => 'UI/UX, Publishing, Development',
                'period' => '2026.01 — 2026.03', 'categories' => ['UI/UX', 'FRONT'],
                'keywords' => ['웹리디자인', 'UIUX디자인', '웹퍼블리싱', '제약기업'],
                'subtitle' => 'pharma craft.',
                'headline' => "56년의 신뢰,\n건일제약이 지켜온 가치",
                'tagline' => 'Design, publish & develop.',
                'overview' => "건일제약은 56년간 쌓아 온 신뢰와 정직한 기술을 기업 웹사이트에서 한눈에 전달하도록 구성한 프로젝트입니다.\n\n깨끗한 생산 환경과 연구 역량을 중심으로 콘텐츠의 우선순위를 정리하고, 디자인부터 퍼블리싱과 개발까지 하나의 흐름으로 진행했습니다.",
                'site_url' => null, 'screen_caption' => 'Main page, desktop.',
            ],
            [
                'slug' => 'sweatie', 'main' => true,
                // 메인 슬라이드(Figma Portfolio 333:14692) 값: 이름 스웨티, 태그라인, 키워드 3개, 흑백 대표 이미지(hero.webp)
                'title' => 'SWEATIE', 'project_name' => 'SWEATIE 러닝 플랫폼 브랜드 웹사이트', 'client' => '스웨티',
                'type' => 'Branding, UI/UX Design, Responsive Web',
                'period' => '2025.07 — 2025.10', 'categories' => ['BRANDING', 'UI/UX'],
                'keywords' => ['UI·UX', '반응형 웹', 'SNS 플랫폼'],
                'subtitle' => 'run together.',
                'headline' => "런닝을 넘어\n함께 성장하는 즐거움",
                'tagline' => 'Beyond the Run, Grow with Joy.',
                'lead' => "Connecting Runners, Inspiring Every Step.\nTurning Everyday Runs into Shared Progress.\nWhere Movement Meets Community.",
                'overview' => "SWEATIE는 러닝 메이트와 함께 목표에 도전하고, 기록과 성취를 공유하는 러닝 플랫폼 브랜드 웹사이트입니다.\n\n러닝 메이트 매칭부터 챌린지, 기록 관리, 커뮤니티까지 주요 콘텐츠를 하나의 흐름으로 연결하고, 역동적인 비주얼과 인터랙션을 활용해 브랜드의 활기찬 에너지를 표현했습니다.",
                'site_url' => 'https://r00neyj.github.io/Sweatie_Brand_Web/', 'screen_caption' => 'Brand site, desktop.',
            ],
            [
                'slug' => 'eat-go', 'main' => true,
                'title' => 'EAT-GO', 'project_name' => 'EAT-GO 식단 관리 앱', 'client' => 'EAT-GO',
                'type' => 'App Branding, UI/UX Design, App Design',
                'period' => '2025.10 — 2025.11', 'categories' => ['UI/UX', 'BRANDING'],
                'keywords' => ['앱디자인', '앱브랜딩', 'UIUX디자인', '식단관리', '캐릭터'],
                'subtitle' => 'eat, log & grow.',
                'headline' => "기록하지 않아도\n저절로 쌓이는 식습관",
                'tagline' => 'App, brand & reward.',
                'lead' => "Every Meal Counted, Nothing to Type.\nTurning Daily Payments into Healthy Habits.\nWhere Small Bites Grow Into Big Change.",
                'overview' => "잇고는 기존 식단 관리 앱의 반복적인 수동 입력과 기록 피로도를 개선하기 위해 기획한 서비스입니다.\n\n카드 결제 내역 기반의 자동 기록으로 사용자의 부담을 줄이고, 직관적인 대시보드와 캐릭터 성장 및 보상 시스템을 통해 꾸준히 식습관을 관리할 수 있도록 설계했습니다.",
                'site_url' => 'https://r00neyj.github.io/Eatgo_Process/', 'screen_caption' => 'Process page, desktop.',
            ],
            [
                'slug' => 'rawdoc', 'main' => true,
                'title' => 'Rawdoc', 'project_name' => 'Rawdoc 마크다운 문서 서비스', 'client' => 'Rawdoc',
                'type' => 'Web Application, Markdown Editor',
                'period' => '2026.09 — 2026.10', 'categories' => ['MVP'],
                'keywords' => ['웹앱', '마크다운에디터', '문서관리', 'MVP개발'],
                'subtitle' => 'write & connect.',
                'headline' => "쓰고, 잇고,\n한곳에서 정리하는 문서",
                'tagline' => 'Product, editor & docs.',
                'lead' => "Write Freely, Connect Every Thought.\nTurning Scattered Notes into Shared Knowledge.\nWhere Documents Find Their Place.",
                'overview' => "Rawdoc은 문서 작성과 정보 관리를 하나의 공간에서 해결할 수 있도록 만든 서비스입니다.\n\n마크다운 편집과 폴더 구조, 문서 간 연결 기능을 통해 정보를 체계적으로 정리할 수 있도록 구성했습니다.",
                'site_url' => 'https://rawdoc.app', 'screen_caption' => 'Editor, desktop.',
            ],
            [
                'slug' => 'afterimage', 'main' => true,
                'title' => 'AFTERIMAGE', 'project_name' => 'AFTERIMAGE 3D 전시 웹사이트', 'client' => 'AFTERIMAGE',
                'type' => '3D Web, Interactive Web',
                'period' => '2026.09 — 2026.10', 'categories' => ['FRONT'],
                'keywords' => ['3D웹', '인터랙티브웹', '온라인전시', '몰입형경험'],
                'subtitle' => 'walk the gallery.',
                'headline' => "작품 속을 걷는\n몰입형 3D 전시",
                'tagline' => '3D, interactive & immersive.',
                'lead' => "Step Inside, Walk Through Every Work.\nTurning Quiet Viewing into Living Space.\nWhere Art Moves with You.",
                'overview' => "AFTERIMAGE 작품을 단순히 화면으로 감상하는 것을 넘어, 사용자가 직접 공간을 탐색하며 전시를 경험할 수 있도록 구성한 3D 웹사이트입니다.\n\n자유로운 이동과 시점 변화를 통해 작품을 다양한 각도에서 감상할 수 있도록 하고, 사용자의 움직임에 따라 새로운 장면이 펼쳐지는 몰입형 전시 경험을 표현했습니다.",
                'site_url' => 'https://tnfh23-web.github.io/afterimage/', 'screen_caption' => 'Exhibition, desktop.',
            ],
            [
                'slug' => 'modoo', 'main' => false,
                'title' => 'Modoo', 'project_name' => 'Modoo 기업 웹 리디자인', 'client' => 'Modoo',
                'type' => 'Web Redesign, Interactive Web',
                'period' => '2026.04 — 2026.06', 'categories' => ['FRONT'],
                'keywords' => ['웹리디자인', '인터랙티브웹', 'GSAP', '스크롤애니메이션'],
                'subtitle' => 'motion for all.',
                'headline' => "역량을 보여주는\n인터랙티브 웹",
                'tagline' => 'Redesign, motion & scroll.',
                'overview' => "모두는 기업의 핵심 역량과 프로젝트 경험을 시각적으로 전달하는 데 초점을 맞춘 웹사이트입니다.\n\n회사 소개부터 포트폴리오, 핵심 역량, 제작 프로세스까지 콘텐츠를 구성하고, GSAP을 활용한 스크롤 애니메이션과 화면 전환 효과를 적용해 사용자가 콘텐츠를 자연스럽게 탐색할 수 있도록 구현했습니다.",
                'site_url' => 'https://tnfh23-web.github.io/react-modoo/', 'screen_caption' => 'Main page, desktop.',
            ],
            [
                'slug' => 'reflow', 'main' => false,
                'title' => 'reflow', 'project_name' => 'reflow 레퍼런스 관리 서비스', 'client' => 'reflow',
                'type' => 'Web Application, UI/UX Design',
                'period' => '2026.09 — 2026.10', 'categories' => ['MVP', 'UI/UX'],
                'keywords' => ['웹앱', 'UIUX디자인', '레퍼런스관리', 'MVP개발'],
                'subtitle' => 'collect & find.',
                'headline' => "흩어진 레퍼런스를\n한곳에 모으다",
                'tagline' => 'Product, save & search.',
                'overview' => "리플로우는 흩어진 웹 디자인 레퍼런스를 한곳에 모아 관리할 수 있도록 만든 서비스입니다.\n\n메모와 태그를 활용해 자료를 저장하고, 검색과 분류 기능으로 필요한 레퍼런스를 쉽게 찾을 수 있도록 구성했습니다.",
                'site_url' => 'https://reflow.tnfh23.workers.dev/', 'screen_caption' => 'Library, desktop.',
            ],
            [
                'slug' => 'dive', 'main' => false,
                'title' => 'DIVE', 'project_name' => 'DIVE 디자인·웹 학습 플랫폼', 'client' => 'DIVE',
                'type' => 'Branding, UI/UX Design, Interactive Web',
                'period' => '2026.07 — 2026.08', 'categories' => ['FRONT', 'BRANDING'],
                'keywords' => ['브랜딩', 'UIUX디자인', '인터랙티브웹', '학습플랫폼'],
                'subtitle' => 'dive into design.',
                'headline' => "디자인과 웹을\n깊이 있게 탐색하다",
                'tagline' => 'Brand, learn & explore.',
                'overview' => "다이브는 디자인과 웹 제작에 필요한 정보를 한곳에서 탐색하고 학습할 수 있도록 만든 플랫폼입니다.\n\n다양한 콘텐츠를 주제별로 분류해 직관적인 레이아웃과 자연스러운 화면 전환을 통해 처음 접하는 사용자도 편리하게 이용할 수 있도록 설계했습니다.",
                'site_url' => 'https://lee-geon-gyu.github.io/DIVE_Web_React_Ts/', 'screen_caption' => 'Main page, desktop.',
            ],
        ];
    }
}
