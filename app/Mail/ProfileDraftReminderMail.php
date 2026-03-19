<?php

namespace App\Mail;

use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfileDraftReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Profile $profile)
    {
        $this->profile->loadMissing(['user']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: [new Address(config('mail.from_info.address'), config('mail.from_info.name'))],
            subject: 'Your Linkadi profile draft is ready - continue anytime',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile-draft-reminder',
        );
    }
}

