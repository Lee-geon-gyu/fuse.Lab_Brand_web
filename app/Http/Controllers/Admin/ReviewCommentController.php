<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewCommentRequest;
use App\Models\Project;
use App\Models\Review;
use App\Models\ReviewComment;
use Illuminate\Http\RedirectResponse;

class ReviewCommentController extends Controller
{
    /** 고객 의견을 반영 완료(resolved)로 처리하거나 되돌림(sent) */
    public function update(ReviewCommentRequest $request, Project $project, Review $review, ReviewComment $comment): RedirectResponse
    {
        $comment->update($request->validated());

        return redirect()
            ->to(route('admin.projects.reviews.edit', [$project, $review]).'#comments')
            ->with('status', '의견 상태를 바꿨습니다.');
    }
}
