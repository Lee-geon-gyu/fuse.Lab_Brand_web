<?php

namespace App\Http\Controllers\Customer;

use App\Enums\DeviceType;
use App\Enums\RequestStatus;
use App\Enums\ReviewKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\IssueReportRequest;
use App\Models\Project;
use App\Models\Review;
use App\Services\Reviews\ReviewDecisionService;
use App\Services\Reviews\ReviewNotifier;
use App\Services\Reviews\ReviewPresenter;
use Illuminate\Http\JsonResponse;

/** 최종 검수 오류 신고 (JSON) */
class IssueReportController extends Controller
{
    public function store(IssueReportRequest $request, Project $project, Review $review, ReviewDecisionService $decisions, ReviewPresenter $presenter, ReviewNotifier $notifier): JsonResponse
    {
        abort_unless($review->kind === ReviewKind::Final, 404);
        abort_unless($decisions->isOpen($review), 409, '이미 응답을 마친 확인 요청입니다.');

        $issue = $project->issueReports()->create([
            ...$request->validated(),
            'review_id' => $review->id,
            'user_id' => $request->user()->id,
            'status' => RequestStatus::Received,
        ]);

        $notifier->notify(
            $project,
            "{$project->title} — 오류 신고",
            "{$request->user()->name} 고객이 최종 검수 중 오류를 신고했습니다.",
            ['제목' => $issue->title, '기기' => DeviceType::from($issue->device)->label(), '페이지' => $issue->page ?: '-'],
            array_filter([$issue->body]),
        );

        return response()->json([
            'issues' => $presenter->issues($review),
            ...$presenter->finalState($review),
        ], 201);
    }
}
