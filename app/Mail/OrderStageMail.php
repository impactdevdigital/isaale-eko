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

/** Tells the customer their order moved on: being prepared, ready, or collected. */
class OrderStageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order, public readonly string $stage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Ìsàlèè Èkó order {$this->order->number} ".match ($this->stage) {
                Order::FULFILMENT_PREPARING => 'is confirmed and being prepared',
                Order::FULFILMENT_READY => $this->pickup() ? 'is ready for pickup' : 'is ready for delivery',
                default => $this->pickup() ? 'has been collected' : 'has been delivered',
            },
            replyTo: [new Address(Setting::get('support_email', 'support@isaleeeko.com'), 'Ìsàlèè Èkó')],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.html.order-stage', text: 'mail.order-stage', with: $this->words());
    }

    private function pickup(): bool
    {
        return $this->order->fulfilment === 'pickup';
    }

    /** @return array{heading: string, body: string} */
    private function words(): array
    {
        [$heading, $body] = match ($this->stage) {
            Order::FULFILMENT_PREPARING => ['Order confirmed and being prepared', 'We have confirmed your order and our team is preparing it now. We will email you again when it is ready.'],
            Order::FULFILMENT_READY => ['Good news, your order is ready! 🎉', $this->pickup()
                ? 'Everything is packed and waiting for you. Come on over and collect it, just bring your order number. We can’t wait to see you!'
                : 'Everything is packed with care and will be on its way to you very soon.'],
            default => ['Enjoy your goodies! 🧡', 'Thank you so much for shopping with us. It is a real joy to help bring a taste of home to your kitchen, and we hope every meal is a delicious one. We look forward to seeing you again soon! If anything is not quite right, just reply to this email.'],
        };

        return ['heading' => $heading, 'body' => $body];
    }
}
