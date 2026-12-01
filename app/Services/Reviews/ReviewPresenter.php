<?php

namespace App\Services\Reviews;

use App\Enums\CommentStatus;
use App\Enums\DeviceType;
use App\Enums\ReviewKind;
use App\Models\IssueReport;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\ReviewPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * 확인 화면(Alpine)에 넘길 데이터 모양. 의견 번호는 확인 요청 안에서 작성 순서(1부터)
 */
class ReviewPresenter
{
    public function __construct(private ReviewDecisionService $decisions) {}

    public function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** @return list<array<string, mixed>> */
    public function pages(Review $review): array
    {
        return $review->pages->values()->map(fn (ReviewPage $page, int $i) => [
            'id' => $page->id,
            'no' => sprintf('%02d', $i + 1),
            'title' => $page->title,
            'image' => $this->imageUrl($page->image_path),
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    public function comments(Review $review): array
    {
        $pages = $review->pages->values();
        $open = $this->decisions->isOpen($review);

        return $review->comments()->get()->values()->map(function (ReviewComment $comment, int $i) use ($review, $pages, $open) {
            return $this->comment($comment, $i + 1, $review, $pages, $open);
        })->all();
    }

    /**
     * @param  Collection<int, ReviewPage>|null  $pages
     * @return array<string, mixed>
     */
    public function comment(ReviewComment $comment, int $no, Review $review, ?Collection $pages = null, ?bool $open = null): array
    {
        $pages ??= $review->pages->values();
        $open ??= $this->decisions->isOpen($review);
        $index = $pages->search(fn (ReviewPage $page) => $page->id === $comment->review_page_id);

        $label = '';
        if ($index !== false) {
            $title = $pages[$index]->title;
            $label = $review->kind === ReviewKind::Document ? sprintf('%02d %s', $index + 1, $title) : $title;
        }

        return [
            'id' => $comment->id,
            'no' => $no,
            'page_id' => $comment->review_page_id,
            'page_label' => $label,
            'anchor' => $comment->anchor,
            'quote' => $comment->quote,
            'x' => $comment->pos_x,
            'y' => $comment->pos_y,
            'body' => $comment->body,
            'status' => $comment->status->value,
            'status_label' => $comment->status->label(),
            'time' => $comment->created_at?->format('m.d H:i'),
            'editable' => $open && $comment->status === CommentStatus::Draft,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function checklist(Review $review): array
    {
        return $review->checklistItems->map(fn ($item) => [
            'id' => $item->id,
            'label' => $item->label,
            'checked' => $item->checked_at !== null,
        ])->all();
    }

    /** @return list<array<string, mixed>> */
    public function issues(Review $review): array
    {
        return $review->issueReports()->get()->map(fn (IssueReport $issue) => $this->issue($issue))->all();
    }

    /** @return array<string, mixed> */
    public function issue(IssueReport $issue): array
    {
        $device = DeviceType::tryFrom((string) $issue->device)?->label();
        $meta = collect([$device, $issue->page])->filter()->implode(' · ');

        return [
            'id' => $issue->id,
            'title' => $issue->title,
            'meta' => $meta,
            'time' => $issue->created_at?->format('m.d'),
            'status' => $issue->status->value,
            'status_label' => $issue->status->label(),
        ];
    }

    /** 최종 승인 가능 여부와 막힌 이유 */
    public function finalState(Review $review): array
    {
        $blocker = $this->decisions->finalBlockers($review);

        return ['can_approve' => $blocker === null && $this->decisions->isOpen($review), 'blocker' => $blocker];
    }
}
