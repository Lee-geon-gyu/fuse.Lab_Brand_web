<?php

namespace App\Http\Controllers\Customer;

use App\Enums\CommentStatus;
use App\Enums\ReviewKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewCommentRequest;
use App\Models\Project;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Services\Reviews\ReviewDecisionService;
use App\Services\Reviews\ReviewPresenter;
use Illuminate\Http\JsonResponse;

/**
 * 문서 의견·화면 리뷰 핀 (JSON). 작성 중(draft) 의견만 수정·삭제할 수 있고, 결정이 끝난 요청은 읽기 전용
 */
class CommentController extends Controller
{
    public function __construct(private ReviewDecisionService $decisions, private ReviewPresenter $presenter) {}

    public function store(ReviewCommentRequest $request, Project $project, Review $review): JsonResponse
    {
        $this->ensureWritable($review);

        $comment = $review->comments()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'status' => CommentStatus::Draft,
        ]);

        return $this->respond($review, $comment, 201);
    }

    public function update(ReviewCommentRequest $request, Project $project, Review $review, ReviewComment $comment): JsonResponse
    {
        $this->ensureWritable($review, $comment);

        $comment->update($request->safe()->only('body'));

        return $this->respond($review, $comment);
    }

    public function destroy(Project $project, Review $review, ReviewComment $comment): JsonResponse
    {
        abort_unless(request()->user()->can('respond', $project), 404);
        $this->ensureWritable($review, $comment);

        $comment->delete();

        return $this->respond($review, null);
    }

    private function ensureWritable(Review $review, ?ReviewComment $comment = null): void
    {
        abort_if($review->kind === ReviewKind::Final, 404);
        abort_unless($this->decisions->isOpen($review), 409, '이미 응답을 마친 확인 요청이라 의견을 바꿀 수 없습니다.');
        abort_if($comment && $comment->status !== CommentStatus::Draft, 409, '이미 보낸 의견은 바꿀 수 없습니다.');
    }

    private function respond(Review $review, ?ReviewComment $comment, int $status = 200): JsonResponse
    {
        $review->load('pages');

        return response()->json([
            'id' => $comment?->id,
            'comments' => $this->presenter->comments($review),
        ], $status);
    }
}
