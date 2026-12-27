<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * 회원가입 인증 코드 메일. 문구는 lang/ko/builder.php 의 mail.registration_code 에 있어요.
 */
class RegistrationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('builder.mail.registration_code.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.registration-code');
    }
}
