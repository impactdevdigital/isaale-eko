<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the shop that someone has ordered. */
class NewOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        $waiting = $this->order->isAwaitingETransfer() ? ' (waiting for e-Transfer)' : '';

        return new Envelope(
            subject: "New order {$this->order->number}: ".money($this->order->total_cents).$waiting,
            replyTo: $this->order->contact_email ? [new Address($this->order->contact_email, (string) $this->order->contact_name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.html.new-order', text: 'mail.new-order');
    }
}
