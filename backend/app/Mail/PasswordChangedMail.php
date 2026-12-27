<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** 비밀번호가 바뀌었다는 알림. 본인이 바꾼 게 아니면 바로 알 수 있게 보내요. */
class PasswordChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public readonly string $changedAt;

    public function __construct()
    {
        $this->changedAt = now()->format(__('builder.mail.password_changed.time_format'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('builder.mail.password_changed.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.password-changed');
    }
}
