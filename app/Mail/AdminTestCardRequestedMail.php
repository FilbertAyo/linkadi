<?php

namespace App\Mail;

use App\Models\TestCardRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminTestCardRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TestCardRequest $testCard) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            subject: 'Test card sent - '.$this->testCard->name.' ('.$this->testCard->phone.')',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-test-card-requested',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
