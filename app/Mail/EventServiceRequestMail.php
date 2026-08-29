<?php

namespace App\Mail;

use App\Models\EventServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EventServiceRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EventServiceRequest $serviceRequest) {}

    public function envelope(): Envelope
    {
        $replyTo = [];

        if (filled($this->serviceRequest->email)) {
            $replyTo[] = new Address($this->serviceRequest->email, $this->serviceRequest->name);
        }

        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            replyTo: $replyTo,
            subject: 'Event package request ['.$this->serviceRequest->package_name.']',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-service-request',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
