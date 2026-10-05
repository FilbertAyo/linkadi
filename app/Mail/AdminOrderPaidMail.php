<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminOrderPaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing(['user', 'package']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from_info.address'), config('mail.from_info.name')),
            subject: 'Payment received - order #'.$this->order->id.' ('.number_format((float) $this->order->total_price).' TZS)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-order-paid',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
