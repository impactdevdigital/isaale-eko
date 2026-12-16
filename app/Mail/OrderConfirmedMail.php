<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->order->isAwaitingETransfer()
                ? "Your Ìsàlèè Èkó order {$this->order->number}: send your Interac e-Transfer"
                : "Your Ìsàlèè Èkó order {$this->order->number} is confirmed",
            // A reply reaches the team rather than the sending address.
            replyTo: [new Address(Setting::get('support_email', 'support@isaleeeko.com'), 'Ìsàlèè Èkó')],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.html.order-confirmed', text: 'mail.order-confirmed');
    }
}
