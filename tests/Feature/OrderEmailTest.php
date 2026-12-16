<?php

use App\Mail\NewOrderMail;
use App\Mail\OrderConfirmedMail;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Checkout\OrderReceipt;
use Illuminate\Support\Facades\Mail;

function anOrder(array $with = []): Order
{
    $order = new Order($with + [
        'number' => 'IS-1', 'contact_name' => 'Ada Obi', 'contact_email' => 'ada@example.com', 'contact_phone' => '+15065550100',
        'payment_method' => 'card', 'status' => Order::STATUS_PAID, 'fulfilment' => 'pickup',
        'subtotal_cents' => 1000, 'discount_cents' => 0, 'delivery_fee_cents' => 0, 'total_cents' => 1000,
        'placed_at' => now(), 'pickup_starts_at' => now()->addDay(),
    ]);
    $order->setRelation('items', collect([new \App\Models\OrderItem(['name' => 'Palm Oil', 'variation_name' => '1L', 'quantity' => 2, 'line_total_cents' => 1000])]));

    return $order;
}

it('emails the shop and the customer, with a hidden copy only when set', function (?string $monitor) {
    Mail::fake();
    config(['mail.order_monitor' => $monitor]);

    app(OrderReceipt::class)->send(anOrder());

    Mail::assertSent(NewOrderMail::class, fn ($m) => $m->hasTo('support@isaleeeko.com')
        && ($monitor ? $m->hasBcc($monitor) : $m->bcc === []));
    Mail::assertSent(OrderConfirmedMail::class, fn ($m) => $m->hasTo('ada@example.com') && $m->bcc === []);
})->with([null, 'watch@example.com']);

it('states the customer, items and payment method in both emails', function () {
    Setting::put('order_alert_email', 'orders@isaleeeko.com');
    $order = anOrder(['payment_method' => 'etransfer', 'status' => Order::STATUS_AWAITING_PAYMENT]);

    $shop = (new NewOrderMail($order))->render();
    $customer = (new OrderConfirmedMail($order))->render();

    expect($shop)->toContain('Ada Obi', '+15065550100', 'Palm Oil', '1L', 'Interac e-Transfer', 'NOT PAID YET')
        ->and($customer)->toContain('Payment method:', 'Interac e-Transfer', 'Already paid?');
});

it('does not tell the shop again when an e-Transfer is confirmed', function () {
    Mail::fake();

    app(OrderReceipt::class)->send(anOrder(['payment_method' => 'etransfer']));

    Mail::assertNotSent(NewOrderMail::class);
    Mail::assertSent(OrderConfirmedMail::class);
});

it('emails the customer once at each stage the admin moves the order to', function () {
    Mail::fake();
    $order = anOrder(['user_id' => \App\Models\User::factory()->create()->id]);
    $order->setRelations([]);
    $order->save();

    $queue = \Livewire\Livewire::test(\App\Livewire\Admin\OrdersQueue::class);

    foreach (['startPreparing', 'startPreparing', 'markAsReady', 'markAsCompleted'] as $step) {
        $queue->call($step, $order->id);
    }

    Mail::assertSentCount(3);
    foreach (['is confirmed and being prepared', 'is ready for pickup', 'has been collected'] as $subject) {
        Mail::assertSent(\App\Mail\OrderStageMail::class, fn ($m) => $m->hasTo('ada@example.com') && str_ends_with($m->envelope()->subject, $subject));
    }
    expect((new \App\Mail\OrderStageMail($order->refresh(), Order::FULFILMENT_READY))->render())->toContain('Pickup time:', 'IS-1', 'ready');
});