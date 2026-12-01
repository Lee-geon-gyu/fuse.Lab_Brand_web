<?php

namespace Tests\Feature\Customer;

use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Models\Project;
use App\Models\Review;
use App\Models\ReviewPage;
use App\Models\User;

/** 고객 확인 화면 테스트 공용 데이터 */
trait ReviewFixtures
{
    /** 1x1 투명 PNG */
    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private function customer(): User
    {
        return User::factory()->create();
    }

    private function project(User $customer, array $attributes = []): Project
    {
        return Project::query()->create($attributes + [
            'customer_id' => $customer->id,
            'title' => 'KUMU 반려견 브랜드 웹사이트',
            'current_step' => ProjectStep::Design,
        ]);
    }

    private function review(Project $project, ReviewKind $kind = ReviewKind::Design, array $attributes = []): Review
    {
        $step = match ($kind) {
            ReviewKind::Document => ProjectStep::Planning,
            ReviewKind::Design => ProjectStep::Design,
            ReviewKind::Final => ProjectStep::Launch,
        };

        return Review::query()->create($attributes + [
            'project_id' => $project->id,
            'step_no' => $step,
            'kind' => $kind,
            'title' => match ($kind) {
                ReviewKind::Document => '기획서',
                ReviewKind::Design => '디자인 시안',
                ReviewKind::Final => '최종 검수',
            },
            'version' => 'v1',
            'status' => ReviewStatus::Pending,
        ]);
    }

    private function page(Review $review, string $title = '메인', int $order = 0): ReviewPage
    {
        return $review->pages()->create(['title' => $title, 'sort_order' => $order, 'content' => '<h2>01. 개요</h2><p>본문</p>']);
    }

    private function url(Project $project, string $path = ''): string
    {
        return "/my/projects/{$project->id}/".$path;
    }
}
