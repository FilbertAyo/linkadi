<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminNewUserMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        $label = $this->user->name ?: $this->user->phone ?: $this->user->email ?: '#'.$this->user->id;

        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            subject: 'New user registered - '.$label,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-new-user',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
