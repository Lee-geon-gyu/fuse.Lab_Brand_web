<?php

namespace App\Mail\Reviews;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * 고객이 확인 화면에서 남긴 응답(승인·수정 요청·서명·오류 신고·유지보수 요청)을 담당자에게 알림
 */
class CustomerActivity extends Mailable
{
    /**
     * @param  array<string, string>  $rows  라벨 => 값
     * @param  list<string>  $notes  고객이 남긴 의견·내용
     */
    public function __construct(
        public string $subjectLine,
        public string $headline,
        public array $rows,
        public array $notes,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[fuse.lab] '.$this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.reviews.customer-activity');
    }
}
