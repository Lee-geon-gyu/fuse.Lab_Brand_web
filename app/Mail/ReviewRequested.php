<?php

namespace App\Mail;

use App\Models\Review;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 새 확인 요청(문서 확인·화면 리뷰·최종 검수)을 고객에게 알림 */
class ReviewRequested extends Mailable
{
    public function __construct(public Review $review) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[fuse.lab] {$this->review->project->title} — {$this->review->kind->label()} 요청",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'admin.projects.mail.review-requested',
            with: ['portalUrl' => route('customer.reviews.show', [$this->review->project, $this->review])],
        );
    }
}
