<?php

namespace Database\Seeders;

use App\Enums\CommentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectStep;
use App\Enums\RequestStatus;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\IssueReport;
use App\Models\MaintenanceRequest;
use App\Models\Project;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\ReviewPage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * 고객 확인 화면 시안 데이터: KUMU 프로젝트(고객 kim@kumu.co.kr)에 STEP 01 서명 · STEP 02 문서 · STEP 04 화면 리뷰 ·
 * STEP 06 최종 검수 · STEP 07 유지보수 요청을 붙임. 다시 실행해도 중복되지 않음 (ProjectSeeder 가 먼저 돌았으면 그 프로젝트를 씀)
 */
class ReviewSeeder extends Seeder
{
    private const ASSETS = __DIR__.'/assets/reviews';

    public function run(): void
    {
        $customer = User::query()->firstOrCreate(
            ['email' => 'kim@kumu.co.kr'],
            ['name' => '김쿠무', 'password' => 'password', 'role' => UserRole::Customer, 'status' => UserStatus::Active, 'company' => 'KUMU'],
        );

        $project = $this->project($customer);

        $this->contract($project, $customer);
        $this->planning($project);
        $this->design($project);
        $this->launch($project);
        $this->maintenance($project, $customer);
    }

    private function project(User $customer): Project
    {
        return Project::query()->where('customer_id', $customer->id)->orderBy('id')->first()
            ?? Project::query()->create([
                'customer_id' => $customer->id,
                'manager_id' => User::query()->where('role', UserRole::Admin)->value('id'),
                'title' => 'KUMU 반려견 브랜드 웹사이트',
                'current_step' => ProjectStep::Launch,
                'progress' => 86,
                'status' => ProjectStatus::Active,
                'kickoff_on' => '2026-10-05',
                'opens_on' => '2026-12-18',
                'maintenance_starts_on' => '2026-12-18',
                'maintenance_ends_on' => '2027-01-17',
            ]);
    }

    // ---------- STEP 01 견적 · 계약 (동의 및 서명 완료) ----------

    private function contract(Project $project, User $customer): void
    {
        $review = $this->review($project, ProjectStep::Contract, ReviewKind::Document, '견적 · 계약서', 'v1', [
            'status' => ReviewStatus::Signed,
            'decided_at' => '2026-10-02 15:20',
            'decided_by' => $customer->id,
            'signature_path' => $this->storeAsset('signature-kim.png', 'signatures/seed/kumu-contract.png'),
        ], '2026-09-30 11:00');

        $this->pages($review, [
            '견적 개요' => '<h2>01. 견적 개요</h2><p>KUMU 반려견 브랜드 웹사이트 제작 견적입니다. 브랜드 소개 · 메뉴 · 매장 안내 · 쿠무 소식 · 고객지원 5개 영역을 반응형으로 제작합니다.</p>'
                .'<table><thead><tr><th>항목</th><th>내용</th></tr></thead><tbody>'
                .'<tr><td>제작 범위</td><td>기획 · 디자인 · 개발 · 오픈 지원</td></tr>'
                .'<tr><td>총 견적</td><td>12,000,000원 (VAT 별도)</td></tr>'
                .'</tbody></table>',
            '작업 범위' => '<h2>02. 작업 범위</h2><p>아래 범위를 계약 금액에 포함합니다.</p><ul><li>메인 · 브랜드 · 메뉴 · 매장 안내 · 문의하기 페이지 디자인 및 개발</li><li>관리자 화면 (공지 · 이벤트 게시판)</li><li>모바일 · 태블릿 반응형 대응</li></ul>',
            '일정 · 납기' => '<h2>03. 일정 · 납기</h2><p>착수일 2026.10.05부터 오픈일 2026.12.18까지 약 10주간 진행합니다.</p>',
            '대금 · 결제' => '<h2>04. 대금 · 결제</h2><table><thead><tr><th>구분</th><th>비율</th></tr></thead><tbody><tr><td>계약금</td><td>40%</td></tr><tr><td>중도금</td><td>30%</td></tr><tr><td>잔금</td><td>30% (오픈 후)</td></tr></tbody></table>',
            '유지보수 · 기타' => '<h2>05. 유지보수 · 기타</h2><p>오픈 후 1개월간 작은 범위의 디자인 수정과 기능 오류를 무상으로 지원합니다. 범위를 넘는 요청은 별도 견적으로 안내합니다.</p>',
        ]);
    }

    // ---------- STEP 02 기획서 · 기능명세 (확인 대기) ----------

    private function planning(Project $project): void
    {
        $v1 = $this->review($project, ProjectStep::Planning, ReviewKind::Document, '기획서', 'v1', [
            'status' => ReviewStatus::ChangesRequested,
            'decided_at' => '2026-10-10 17:40',
            'overall_comment' => '전체 구성은 좋습니다. 사이트맵 쪽만 한 번 더 정리 부탁드려요.',
        ], '2026-10-08 10:00');
        $pages = $this->pages($v1, $this->planningChapters(false));
        $this->comment($v1, $pages[2], '쿠무 소식 메뉴에 이벤트도 들어가야 합니다.', CommentStatus::Resolved, '2026-10-09 14:02', anchor: '1');

        $v12 = $this->review($project, ProjectStep::Planning, ReviewKind::Document, '기획서', 'v1.2', [
            'status' => ReviewStatus::Pending,
            'due_on' => '2026-10-20',
        ], '2026-10-15 10:00');
        $pages = $this->pages($v12, $this->planningChapters(true));
        $this->comment($v12, $pages[2], '이벤트 게시판은 오픈 때 같이 열고 싶습니다. 일정에 영향이 있을까요?', CommentStatus::Draft, '2026-10-16 10:05', anchor: '2');
        $this->comment($v12, $pages[3], '매장 안내 지도는 네이버 지도로 연동 부탁드립니다.', CommentStatus::Draft, '2026-10-16 10:11', anchor: '4');

        $spec = $this->review($project, ProjectStep::Planning, ReviewKind::Document, '기능명세서', 'v1.1', [
            'status' => ReviewStatus::Pending,
            'due_on' => '2026-10-20',
        ], '2026-10-15 11:30');
        $this->pages($spec, [
            '공통 기능' => '<h2>01. 공통 기능</h2><table><thead><tr><th>기능</th><th>설명</th></tr></thead><tbody><tr><td>헤더</td><td>1depth 4개 메뉴, 모바일 햄버거 메뉴, 언어 전환(KO)</td></tr><tr><td>푸터</td><td>사업자 정보, SNS 링크, 개인정보 처리방침</td></tr><tr><td>상단 띠배너</td><td>관리자가 문구와 노출 기간을 설정</td></tr></tbody></table>',
            '메인' => '<h2>02. 메인</h2><table><thead><tr><th>영역</th><th>설명</th></tr></thead><tbody><tr><td>시즌 배너</td><td>이미지 3장 슬라이드, 5초 자동 전환, 점 표시</td></tr><tr><td>추천 메뉴</td><td>관리자가 고른 메뉴 3개를 카드로 노출</td></tr><tr><td>매장 바로가기</td><td>가까운 매장 안내 페이지로 이동</td></tr></tbody></table>',
            '메뉴' => '<h2>03. 메뉴</h2><p>카테고리(커피 · 베이커리 · 시즌 한정)별로 메뉴를 나눠 보여주고, 상세에서 가격과 알레르기 정보를 안내합니다.</p><ul><li>카테고리 필터는 새로고침 없이 전환</li><li>품절 메뉴는 흐리게 표시</li></ul>',
            '매장 안내' => '<h2>04. 매장 안내</h2><p>매장 목록, 영업시간, 지도 연동(네이버 지도)을 제공합니다.</p>',
            '문의하기' => '<h2>05. 문의하기</h2><p>이름 · 연락처 · 문의 내용을 받고 개인정보 수집 동의를 필수로 받습니다. 접수되면 관리자에게 메일이 발송됩니다.</p>',
        ]);
    }

    /** @return array<string, string> */
    private function planningChapters(bool $revised): array
    {
        $sitemap = '<div class="rv-sitemap"><div class="rv-sitemap-home">Home</div><div class="rv-sitemap-cols">'
            .'<div class="rv-sitemap-col"><strong>브랜드</strong><span>브랜드 스토리</span><span>매장 안내</span></div>'
            .'<div class="rv-sitemap-col"><strong>메뉴</strong><span>커피</span><span>베이커리</span><span>시즌 한정</span></div>'
            .'<div class="rv-sitemap-col"><strong>쿠무 소식</strong><span>공지사항</span>'.($revised ? '<span>이벤트</span>' : '').'</div>'
            .'<div class="rv-sitemap-col"><strong>고객지원</strong><span>FAQ</span><span>문의하기</span></div>'
            .'</div></div>';

        return [
            '프로젝트 개요' => '<h2>01. 프로젝트 개요</h2><p>쿠무(KUMU)는 반려견과 함께 즐기는 카페 · 베이커리 브랜드입니다. 브랜드의 따뜻한 분위기를 담고 시즌 메뉴를 가장 먼저 알리는 브랜드 웹사이트를 새로 만듭니다.</p><ul><li>브랜드 이야기와 시즌 메뉴를 한눈에 보여주기</li><li>매장 정보와 문의 접수를 쉽게 하기</li></ul>',
            '타깃 · 목표' => '<h2>02. 타깃 · 목표</h2><p>주 타깃은 반려견과 함께 카페를 찾는 20~40대입니다. 모바일 방문 비중이 높아 모바일 우선으로 설계합니다.</p><ul><li>오픈 3개월 내 월 방문자 3만 명</li><li>문의 접수 월 50건</li></ul>',
            '사이트맵' => '<h2>03. 사이트맵</h2><p>브랜드 소개와 메뉴 탐색을 중심으로 1depth 4개 메뉴로 구성합니다. 쿠무 소식은 공지와 이벤트를 함께 운영하는 게시판 형태로 설계합니다.</p>'
                .'<blockquote>쿠무 소식 &gt; 이벤트 게시판은 오픈 이후 운영 단계에서 추가하는 것을 권장합니다.</blockquote>'.$sitemap,
            '페이지별 기능' => '<h2>04. 페이지별 기능</h2><table><thead><tr><th>페이지</th><th>주요 기능</th></tr></thead><tbody>'
                .'<tr><td>메인</td><td>시즌 배너 슬라이드, 추천 메뉴, 매장 바로가기</td></tr>'
                .'<tr><td>메뉴</td><td>카테고리 필터, 메뉴 상세 (가격 · 알레르기 정보)</td></tr>'
                .'<tr><td>매장 안내</td><td>매장 목록, 영업시간, 지도 연동</td></tr>'
                .'<tr><td>문의하기</td><td>문의 폼, 개인정보 동의, 관리자 메일 발송</td></tr>'
                .'</tbody></table>',
            '일정 · 산출물' => '<h2>05. 일정 · 산출물</h2><table><thead><tr><th>단계</th><th>기간 · 산출물</th></tr></thead><tbody>'
                .'<tr><td>기획</td><td>10.05 – 10.20 · 기획서, 기능명세서</td></tr>'
                .'<tr><td>디자인</td><td>10.21 – 11.20 · 디자인 시안 (메인 · 서브)</td></tr>'
                .'<tr><td>개발</td><td>11.21 – 12.10 · 반응형 웹사이트, 관리자</td></tr>'
                .'<tr><td>검수 · 오픈</td><td>12.11 – 12.18 · 검수 체크리스트, 오픈</td></tr>'
                .'</tbody></table>',
        ];
    }

    // ---------- STEP 04 디자인 시안 ----------

    private function design(Project $project): void
    {
        $main = $this->storeAsset('kumu-main.png', 'reviews/seed/kumu-main.png');
        $about = $this->storeAsset('kumu-about.png', 'reviews/seed/kumu-about.png');
        $portfolio = $this->storeAsset('kumu-portfolio.png', 'reviews/seed/kumu-portfolio.png');

        $v1 = $this->review($project, ProjectStep::Design, ReviewKind::Design, '디자인 시안', 'v1', [
            'status' => ReviewStatus::ChangesRequested,
            'decided_at' => '2026-11-06 16:10',
            'overall_comment' => '톤은 좋은데 몇 군데 손봐주세요.',
        ], '2026-11-04 10:00');
        $v1Pages = $this->imagePages($v1, ['메인' => $main, '서브 · 소개' => $about]);
        $this->comment($v1, $v1Pages[0], '상단 띠배너 색이 너무 어두워 보여요.', CommentStatus::Resolved, '2026-11-05 11:20', x: 50, y: 3);
        $this->comment($v1, $v1Pages[0], '메뉴 글자 크기를 키워주세요.', CommentStatus::Resolved, '2026-11-05 11:26', x: 38, y: 11);

        $v2 = $this->review($project, ProjectStep::Design, ReviewKind::Design, '디자인 시안', 'v2', [
            'status' => ReviewStatus::Pending,
            'due_on' => '2026-11-25',
        ], '2026-11-18 10:00');
        $pages = $this->imagePages($v2, ['메인' => $main, '서브 · 소개' => $about, '서브 · 포트폴리오' => $portfolio]);
        $this->comment($v2, $pages[0], "메인 타이틀 'Hello, Berry Season' 폰트를 조금 더 굵게 해주세요.", CommentStatus::Draft, '2026-11-19 14:12', x: 47.833, y: 24.751);
        $this->comment($v2, $pages[0], '좌측 상품 설명 글자가 작아 보여요. 모바일에서도 확인 부탁드립니다.', CommentStatus::Draft, '2026-11-19 14:16', x: 13.667, y: 81.650);
        $this->comment($v2, $pages[0], '음료 이미지 대신 시즌 한정 케이크 사진으로 교체 부탁드립니다.', CommentStatus::Draft, '2026-11-19 14:20', x: 85.333, y: 61.735);
        $v2->forceFill(['overall_comment' => '전반적인 톤은 좋습니다. 위 3가지만 반영 부탁드려요.'])->saveQuietly();
    }

    // ---------- STEP 06 최종 검수 ----------

    private function launch(Project $project): void
    {
        $review = $this->review($project, ProjectStep::Launch, ReviewKind::Final, '최종 검수', 'v1', [
            'status' => ReviewStatus::Pending,
            'due_on' => '2026-12-17',
        ], '2026-12-15 10:00');

        $this->imagePages($review, ['staging 화면' => $this->storeAsset('kumu-main.png', 'reviews/seed/kumu-main.png')]);

        foreach (['메인 · 서브 페이지 PC 화면', '모바일 화면', '문의 폼 발송 테스트', '메뉴 · 링크 이동', '문구 · 오탈자'] as $order => $label) {
            $item = $review->checklistItems()->updateOrCreate(['label' => $label], ['sort_order' => $order]);
            $item->forceFill(['checked_at' => $order < 3 ? '2026-12-15 15:'.sprintf('%02d', 10 + $order * 7) : null])->saveQuietly();
        }

        $issue = IssueReport::query()->updateOrCreate(
            ['project_id' => $project->id, 'review_id' => $review->id, 'title' => '모바일 메뉴 닫기 버튼이 반응하지 않아요.'],
            ['user_id' => $project->customer_id, 'device' => 'mobile', 'page' => '메인', 'body' => '모바일에서 메뉴를 열면 X 버튼이 눌리지 않습니다.', 'status' => RequestStatus::InProgress],
        );
        $issue->forceFill(['created_at' => '2026-12-15 16:40'])->saveQuietly();
    }

    // ---------- STEP 07 유지보수 ----------

    private function maintenance(Project $project, User $customer): void
    {
        $rows = [
            ['메뉴 페이지 배너 문구 교체', ['design'], 'kumu.co.kr/menu', "메뉴 페이지 상단 배너 문구를 '겨울 한정 메뉴'로 바꿔주세요.", RequestStatus::Received, '2026-12-28 10:20'],
            ['메인 배너 이미지 교체', ['content'], 'kumu.co.kr', '메인 배너 이미지를 첨부한 새 이미지로 교체해 주세요.', RequestStatus::InProgress, '2026-12-26 15:05'],
            ['모바일 메뉴 닫기 버튼 오류', ['bug'], 'kumu.co.kr', '모바일에서 메뉴 닫기 버튼이 눌리지 않습니다.', RequestStatus::Done, '2026-12-22 09:40'],
        ];

        foreach ($rows as [$title, $types, $url, $body, $status, $at]) {
            $request = MaintenanceRequest::query()->updateOrCreate(
                ['project_id' => $project->id, 'title' => $title],
                ['user_id' => $customer->id, 'types' => $types, 'page_url' => $url, 'body' => $body, 'status' => $status],
            );
            $this->stamp($request, $at);
        }
    }

    // ---------- 도우미 ----------

    /** @param  array<string, mixed>  $values */
    private function review(Project $project, ProjectStep $step, ReviewKind $kind, string $title, string $version, array $values, string $createdAt): Review
    {
        $review = Review::query()->updateOrCreate(
            ['project_id' => $project->id, 'step_no' => $step->value, 'kind' => $kind, 'title' => $title, 'version' => $version],
            $values,
        );
        $this->stamp($review, $createdAt);

        return $review;
    }

    /**
     * 문서 장(章) 저장
     *
     * @param  array<string, string>  $chapters  제목 => HTML
     * @return list<ReviewPage>
     */
    private function pages(Review $review, array $chapters): array
    {
        $pages = [];
        $order = 0;
        foreach ($chapters as $title => $html) {
            $pages[] = $review->pages()->updateOrCreate(['sort_order' => $order++], ['title' => $title, 'content' => $html]);
        }

        return $pages;
    }

    /**
     * 화면 리뷰의 화면 저장
     *
     * @param  array<string, string>  $screens  제목 => 이미지 경로(public 디스크)
     * @return list<ReviewPage>
     */
    private function imagePages(Review $review, array $screens): array
    {
        $pages = [];
        $order = 0;
        foreach ($screens as $title => $path) {
            $pages[] = $review->pages()->updateOrCreate(['sort_order' => $order++], ['title' => $title, 'image_path' => $path]);
        }

        return $pages;
    }

    private function comment(Review $review, $page, string $body, CommentStatus $status, string $at, ?string $anchor = null, ?float $x = null, ?float $y = null): void
    {
        $comment = ReviewComment::query()->updateOrCreate(
            ['review_id' => $review->id, 'body' => $body],
            ['review_page_id' => $page->id, 'user_id' => $review->project->customer_id, 'status' => $status, 'anchor' => $anchor, 'pos_x' => $x, 'pos_y' => $y],
        );
        $this->stamp($comment, $at);
    }

    /** 시안에 맞춘 작성 시각 */
    private function stamp(Model $model, string $at): void
    {
        $model->forceFill(['created_at' => $at])->saveQuietly();
    }

    /** 시드 이미지를 public 디스크로 복사하고 경로를 돌려줌 (이미 있으면 그대로) */
    private function storeAsset(string $file, string $path): string
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $disk->put($path, file_get_contents(self::ASSETS.'/'.$file));
        }

        return $path;
    }
}
