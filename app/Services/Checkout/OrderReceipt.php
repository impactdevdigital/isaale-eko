<?php

namespace App\Services\Checkout;

use App\Mail\NewOrderMail;
use App\Mail\OrderConfirmedMail;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Messaging\SmsSender;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the shopper their order is confirmed, on the channel they verified.
 */
class OrderReceipt
{
    public function __construct(private SmsSender $sms) {}

    public function send(Order $order): void
    {
        $this->tellShop($order);

        if ($order->contact_email) {
            Mail::to($order->contact_email)->send(new OrderConfirmedMail($order));

            return;
        }

        if ($order->contact_phone) {
            $this->sms->send($order->contact_phone, "Ìsàlèè Èkó: order {$order->number} is confirmed. Total ".money($order->total_cents).'. '.route('orders.show', $order));
        }
    }

    /**
     * The shop hears of every new order once. Staff confirming an e-Transfer
     * is not a new order: they were told when it was placed.
     */
    private function tellShop(Order $order): void
    {
        if ($order->payment_method === 'etransfer' && $order->status === Order::STATUS_PAID) {
            return;
        }

        // A problem here must not stop the customer's confirmation.
        try {
            $mail = Mail::to(Setting::get('order_alert_email') ?: Setting::get('support_email', 'support@isaleeeko.com'));

            // Hidden copy for the developers, when set in the server's settings.
            if ($monitor = config('mail.order_monitor')) {
                $mail->bcc($monitor);
            }

            $mail->send(new NewOrderMail($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
