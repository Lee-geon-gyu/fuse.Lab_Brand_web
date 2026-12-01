<?php

namespace App\Http\Controllers\Customer;

use App\Enums\ReviewKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ChecklistToggleRequest;
use App\Models\ChecklistItem;
use App\Models\Project;
use App\Models\Review;
use App\Services\Reviews\ReviewDecisionService;
use App\Services\Reviews\ReviewPresenter;
use Illuminate\Http\JsonResponse;

/** 최종 검수 체크리스트 체크·해제 (JSON) */
class ChecklistController extends Controller
{
    public function update(ChecklistToggleRequest $request, Project $project, Review $review, ChecklistItem $checklistItem, ReviewDecisionService $decisions, ReviewPresenter $presenter): JsonResponse
    {
        abort_unless($review->kind === ReviewKind::Final, 404);
        abort_unless($decisions->isOpen($review), 409, '이미 응답을 마친 확인 요청입니다.');

        $checklistItem->update(['checked_at' => $request->boolean('checked') ? now() : null]);

        return response()->json([
            'items' => $presenter->checklist($review->load('checklistItems')),
            ...$presenter->finalState($review),
        ]);
    }
}
