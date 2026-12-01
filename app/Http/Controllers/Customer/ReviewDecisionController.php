<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewDecisionRequest;
use App\Models\Project;
use App\Models\Review;
use App\Services\Reviews\ReviewDecisionService;
use Illuminate\Http\JsonResponse;

/** 확인 완료 · 이대로 승인 · 최종 승인 · 수정 요청 보내기 */
class ReviewDecisionController extends Controller
{
    public function store(ReviewDecisionRequest $request, Project $project, Review $review, ReviewDecisionService $decisions): JsonResponse
    {
        $overall = $request->validated('overall_comment');

        if ($request->validated('action') === 'approve') {
            $decisions->approve($review, $request->user(), $overall);
        } else {
            $decisions->requestChanges($review, $request->user(), $overall);
        }

        return response()->json([
            'status' => $review->status->value,
            'message' => $review->status->label().' 처리했습니다.',
        ]);
    }
}
