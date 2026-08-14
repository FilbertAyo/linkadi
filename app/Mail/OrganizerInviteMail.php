<?php

namespace App\Mail;

use App\Enums\EventStaffRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrganizerInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Event $event,
        public EventStaffRole $role,
        public ?string $password = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->password
            ? "You've been invited to manage {$this->event->title}"
            : "You've been added to {$this->event->title}";

        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: [new Address(config('mail.from_info.address'), config('mail.from_info.name'))],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.organizer-invite',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
