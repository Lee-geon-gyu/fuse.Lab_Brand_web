<?php

namespace App\Services\Reviews;

use App\Enums\CommentStatus;
use App\Enums\ProjectStep;
use App\Enums\RequestStatus;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * 확인 요청에 대한 고객의 결정: 승인 · 수정 요청 보내기 · 동의 및 서명
 * 결정이 끝난 요청(pending 아님)은 읽기 전용이므로 모든 변경은 pending 일 때만 허용
 */
class ReviewDecisionService
{
    public function __construct(private ReviewNotifier $notifier) {}

    /** 고객이 의견·체크리스트·오류 신고를 바꿀 수 있는 상태인가 */
    public function isOpen(Review $review): bool
    {
        return $review->status === ReviewStatus::Pending;
    }

    /** STEP 01 문서는 확인 완료 대신 동의 및 서명으로 마침 */
    public function requiresSignature(Review $review): bool
    {
        return $review->kind === ReviewKind::Document && $review->step_no === ProjectStep::Contract;
    }

    /** 최종 승인 조건: 체크리스트를 모두 확인했고 처리되지 않은 오류 신고가 없음 */
    public function finalBlockers(Review $review): ?string
    {
        if ($review->checklistItems()->whereNull('checked_at')->exists()) {
            return '체크리스트를 모두 확인해 주세요.';
        }

        if ($review->issueReports()->where('status', '!=', RequestStatus::Done)->exists()) {
            return '처리되지 않은 오류 신고가 있습니다. 처리가 끝나면 최종 승인할 수 있습니다.';
        }

        return null;
    }

    /** 수정 요청 보내기: 작성 중 의견을 보냄 상태로 바꾸고 변경 요청으로 마침 */
    public function requestChanges(Review $review, User $user, ?string $overall): void
    {
        $this->ensureOpen($review);

        if ($review->kind === ReviewKind::Final) {
            $this->reject('최종 검수는 오류 신고로 수정을 요청해 주세요.', 409);
        }

        $drafts = $review->comments()->where('status', CommentStatus::Draft)->count();
        if ($drafts === 0 && blank($overall)) {
            $this->reject('보낼 의견이 없습니다. 의견을 남기거나 전체 의견을 입력해 주세요.', 422);
        }

        $this->decide($review, $user, ReviewStatus::ChangesRequested, $overall);
        $this->notifier->reviewResponded($review, '수정 요청을 보냈습니다.', $this->notes($review, $overall));
    }

    /** 확인 완료 · 이대로 승인 · 최종 승인 */
    public function approve(Review $review, User $user, ?string $overall): void
    {
        $this->ensureOpen($review);

        if ($this->requiresSignature($review)) {
            $this->reject('이 문서는 동의 및 서명으로 확인해 주세요.', 409);
        }

        if ($review->kind === ReviewKind::Final && ($blocker = $this->finalBlockers($review))) {
            $this->reject($blocker, 409);
        }

        $this->decide($review, $user, ReviewStatus::Approved, $overall);
        $this->notifier->reviewResponded(
            $review,
            $review->kind === ReviewKind::Final ? '최종 승인을 했습니다. 오픈을 진행해 주세요.' : '확인을 완료했습니다.',
            $this->notes($review, $overall),
        );
    }

    /** 동의 및 서명: 서명 PNG 를 public 디스크에 저장하고 signed 로 마침 */
    public function sign(Review $review, User $user, string $png): void
    {
        $this->ensureOpen($review);

        if (! $this->requiresSignature($review)) {
            $this->reject('서명이 필요한 문서가 아닙니다.', 409);
        }

        $path = "signatures/{$review->project_id}/{$review->id}-".now()->format('YmdHis').'.png';
        Storage::disk('public')->put($path, $png);

        $review->signature_path = $path;
        $this->decide($review, $user, ReviewStatus::Signed, null);
        $this->notifier->reviewResponded($review, '동의 및 서명을 마쳤습니다.');
    }

    private function decide(Review $review, User $user, ReviewStatus $status, ?string $overall): void
    {
        DB::transaction(function () use ($review, $user, $status, $overall) {
            $review->comments()->where('status', CommentStatus::Draft)->update(['status' => CommentStatus::Sent]);

            $review->forceFill([
                'status' => $status,
                'overall_comment' => filled($overall) ? $overall : $review->overall_comment,
                'decided_at' => now(),
                'decided_by' => $user->id,
            ])->save();
        });
    }

    /** @return list<string> */
    private function notes(Review $review, ?string $overall): array
    {
        $notes = $review->comments()->where('status', CommentStatus::Sent)->get()
            ->map(fn ($comment, $i) => ($i + 1).'. '.$comment->body)
            ->all();

        if (filled($overall)) {
            $notes[] = '전체 의견: '.$overall;
        }

        return $notes;
    }

    private function ensureOpen(Review $review): void
    {
        if (! $this->isOpen($review)) {
            $this->reject('이미 응답을 마친 확인 요청입니다.', 409);
        }
    }

    private function reject(string $message, int $status): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
