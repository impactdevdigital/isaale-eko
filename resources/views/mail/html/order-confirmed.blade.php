@extends('mail.html.layout')
@php($waiting = $order->isAwaitingETransfer())
@php($etransfer = config('payments.etransfer'))
@section('title', 'Order '.$order->number)
@section('preview', $waiting ? 'Send your Interac e-Transfer to complete your order.' : 'Thank you, your order is confirmed.')
@section('body')
    <h1 style="margin:0 0 8px;font-size:22px;line-height:28px;">Thank you, {{ str($order->contact_name)->before(' ') }}</h1>

    @if ($waiting)
        <p style="margin:0 0 16px;">We’ve reserved your order <strong>{{ $order->number }}</strong>. To complete it, send an Interac e-Transfer:</p>
        <p style="margin:0 0 16px;padding:14px 16px;border-radius:8px;background:#FFF1C4;">
            To: <strong>{{ $etransfer['email'] }}</strong> ({{ $etransfer['recipient'] }})<br>
            Amount: <strong>{{ money($order->total_cents) }}</strong><br>
            Message: <strong>{{ $order->number }}</strong>
        </p>
        <p style="margin:0 0 20px;">We start preparing your order once the transfer arrives. Please send it by {{ $order->placed_at->copy()->addHours($etransfer['hold_hours'])->setTimezone(config('shop.timezone'))->format('l j M, H:i') }} or the order may be cancelled.</p>
        <p style="margin:0 0 20px;"><strong>Already paid?</strong> If you have already sent it, you don’t need to send it again. Someone from our team will confirm your payment, and you will then receive your order confirmation email.</p>
    @else
        <p style="margin:0 0 20px;">Your order <strong>{{ $order->number }}</strong> is confirmed.</p>
    @endif

    @include('mail.html.summary')

    <p style="margin:0 0 16px;">
        <strong>Payment method:</strong> {{ $order->paymentMethodLabel() }}{{ $order->status === \App\Models\Order::STATUS_PAID ? ' (paid)' : ($waiting ? ' (waiting for your transfer)' : '') }}<br>
        @if ($order->fulfilment === 'pickup')
            <strong>Pickup location:</strong> <a href="{{ \App\Models\Order::pickupMapUrl() }}" style="color:#111111;text-decoration:underline;">{{ config('shop.pickup.address') }}</a><br>
            <strong>Pickup time:</strong> {{ $order->pickupTimeLabel() }}
        @else
            <strong>Delivering to:</strong> {{ $order->delivery_address['street'] }}, {{ $order->delivery_address['city'] }} {{ $order->delivery_address['postal_code'] }}
        @endif
    </p>

    @include('mail.html.button', ['url' => route('orders.show', $order), 'label' => 'View your order'])
@endsection
