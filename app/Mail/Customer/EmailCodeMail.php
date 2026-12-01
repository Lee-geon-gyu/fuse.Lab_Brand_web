<?php

namespace App\Mail\Customer;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** 회원가입 이메일 인증 코드 */
class EmailCodeMail extends Mailable
{
    public function __construct(public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[fuse.lab] 이메일 인증 코드');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.customer.email-code');
    }
}
