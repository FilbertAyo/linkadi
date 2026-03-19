<?php

namespace App\Mail;

use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProfilePaymentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Profile $profile)
    {
        $this->profile->loadMissing(['user', 'order']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: [new Address(config('mail.from_info.address'), config('mail.from_info.name'))],
            subject: 'Action required: complete payment for your Linkadi profile',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile-payment-reminder',
        );
    }
}

