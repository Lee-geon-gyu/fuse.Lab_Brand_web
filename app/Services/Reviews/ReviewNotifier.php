<?php

namespace App\Services\Reviews;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\Reviews\CustomerActivity;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * 고객 응답을 담당자(project.manager, 없으면 사용 중인 관리자 모두)에게 메일로 알림. 응답을 보낸 뒤(defer) 발송
 */
class ReviewNotifier
{
    /**
     * @param  array<string, string>  $rows
     * @param  list<string>  $notes
     */
    public function notify(Project $project, string $subject, string $headline, array $rows = [], array $notes = []): void
    {
        $recipients = $this->recipients($project);
        if ($recipients === []) {
            return;
        }

        $project->loadMissing('customer');
        $rows = ['프로젝트' => $project->title, '고객' => $project->customer?->name ?? '-'] + $rows;
        $url = route('admin.projects.show', [$project]);

        defer(fn () => Mail::to($recipients)->send(new CustomerActivity($subject, $headline, $rows, $notes, $url)));
    }

    /** 확인 요청에 대한 응답 알림 */
    public function reviewResponded(Review $review, string $headline, array $notes = []): void
    {
        $this->notify(
            $review->project,
            "{$review->project->title} — {$headline}",
            "{$review->project->customer?->name} 고객이 {$review->title} {$review->version} 에 대해 {$headline}",
            ['단계' => $review->step_no->label(), '확인 요청' => "{$review->title} {$review->version}"],
            $notes,
        );
    }

    /** @return list<string> */
    private function recipients(Project $project): array
    {
        $manager = $project->manager;
        if ($manager && $manager->isActive()) {
            return [$manager->email];
        }

        return User::query()
            ->where('role', UserRole::Admin)
            ->where('status', UserStatus::Active)
            ->pluck('email')
            ->all();
    }
}
