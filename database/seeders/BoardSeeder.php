<?php

namespace Database\Seeders;

use App\Enums\BoardType;
use App\Enums\PostStatus;
use App\Models\Board;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/** 게시판 6개와 표본 글. 다시 실행해도 중복되지 않음 (portfolio·portfolio-sub 의 항목은 PortfolioSeeder 가 채움) */
class BoardSeeder extends Seeder
{
    public function run(): void
    {
        $boards = [
            ['portfolio', '포트폴리오', BoardType::Portfolio, true, null],
            ['portfolio-sub', '포트폴리오-sub', BoardType::Portfolio, true, null],
            ['notice', '공지', BoardType::List, false, null],
            ['faq', 'FAQ', BoardType::List, false, null],
            ['recruit', '채용 공고', BoardType::List, false, null],
            ['pricing', '요금표', BoardType::Table, false, [
                ['key' => 'plan', 'label' => '플랜'],
                ['key' => 'price', 'label' => '가격'],
                ['key' => 'period', 'label' => '기간'],
                ['key' => 'scope', 'label' => '범위'],
            ]],
        ];

        foreach ($boards as $i => [$key, $name, $type, $system, $columns]) {
            $board = Board::query()->firstOrCreate(['key' => $key], [
                'name' => $name,
                'type' => $type,
                'columns' => $columns,
                'is_system' => $system,
            ]);
            // 순서·시스템 여부는 항상 시안대로 맞춤 (이름은 관리자가 바꿨을 수 있어 건드리지 않음)
            $board->update(['sort_order' => $i + 1, 'is_system' => $system]);
            // 시안(Figma)의 탭 이름. 예전 시드가 만든 '포트폴리오-main' 은 시안 이름으로 바꿈
            if ($key === 'portfolio' && $board->name === '포트폴리오-main') {
                $board->update(['name' => '포트폴리오']);
            }
        }

        $author = User::query()->where('email', 'admin@fuselab.example')->value('id');

        // 게시판 표본 글
        $posts = [
            'notice' => [
                ['연말 휴무 안내 (12.29 – 01.02)', '<p>12월 29일부터 1월 2일까지 휴무입니다. 문의는 메일로 남겨 주세요.</p>', '2026-11-21', 88, true],
                ['개인정보처리방침 개정 안내', '<p>개인정보처리방침이 개정되었습니다. 변경 내용은 아래와 같습니다.</p><ul><li>수집 항목 정리</li><li>보관 기간 명시</li></ul>', '2026-11-03', 64, false],
            ],
            'faq' => [
                ['견적 요청 후 답변까지 얼마나 걸리나요?', '<p>영업일 기준 2일 안에 담당자가 메일로 답변드립니다.</p>', '2026-11-12', 521, false],
                ['제작 기간은 보통 어느 정도인가요?', '<p>브랜드 사이트 기준 4~8주이며, 범위에 따라 달라집니다.</p>', '2026-10-30', 310, false],
            ],
            'recruit' => [
                ['프론트엔드 개발자 (경력 2년 이상)', '<h2>담당 업무</h2><p>브랜드 웹사이트 퍼블리싱과 프론트엔드 개발을 맡습니다.</p>', '2026-10-28', 903, false],
            ],
        ];

        foreach ($posts as $key => $list) {
            $board = Board::query()->where('key', $key)->firstOrFail();
            foreach ($list as $n => [$title, $body, $date, $views, $pinned]) {
                Post::query()->updateOrCreate(
                    ['board_id' => $board->id, 'title' => $title],
                    [
                        'user_id' => $author,
                        'body' => $body,
                        'status' => PostStatus::Published,
                        'is_pinned' => $pinned,
                        'views' => $views,
                        'sort_order' => $n + 1,
                        'published_at' => $date.' 10:00:00',
                    ],
                );
            }
        }

        $pricing = Board::query()->where('key', 'pricing')->firstOrFail();
        $rows = [
            ['Landing', '300만원~', '2~3주', '원페이지 사이트 · 반응형'],
            ['Brand', '700만원~', '4~6주', '브랜드 사이트 5~8페이지'],
            ['Commerce', '1,200만원~', '6~8주', '상품 · 결제 연동'],
            ['MVP', '1,800만원~', '8~10주', '기획 · 디자인 · 개발'],
            ['Maintenance', '월 50만원~', '월 단위', '운영 · 수정 요청 대응'],
        ];
        foreach ($rows as $n => $row) {
            Post::query()->updateOrCreate(
                ['board_id' => $pricing->id, 'title' => $row[0]],
                [
                    'user_id' => $author,
                    'data' => array_combine(['plan', 'price', 'period', 'scope'], $row),
                    'status' => PostStatus::Published,
                    'sort_order' => $n + 1,
                    'published_at' => '2026-11-01 09:00:00',
                ],
            );
        }
    }
}
