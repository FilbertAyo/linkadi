<?php

namespace App\Mail;

use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfileExpiryReminderMail extends Mailable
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
            subject: 'Your Linkadi profile subscription is expiring soon',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile-expiry-reminder',
        );
    }
}

