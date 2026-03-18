<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Mail\Mailable as MailableContract;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LegalUpdatedMail extends Mailable implements MailableContract
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: [new Address(config('mail.from_info.address'), config('mail.from_info.name'))],
            subject: 'Important update to Linkadi legal terms',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.legal-updated',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

