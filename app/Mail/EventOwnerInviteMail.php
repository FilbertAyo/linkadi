<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventOwnerInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Event $event,
        public ?string $password = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->password
            ? "Your event {$this->event->title} is ready on Linkadi"
            : "You've been assigned as owner of {$this->event->title}";

        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: [new Address(config('mail.from_info.address'), config('mail.from_info.name'))],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-owner-invite',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
