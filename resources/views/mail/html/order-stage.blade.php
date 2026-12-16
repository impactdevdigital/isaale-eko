@extends('mail.html.layout')
@section('title', $heading)
@section('preview', $body)
@section('body')
    <h1 style="margin:0 0 8px;font-size:22px;line-height:28px;">{{ $heading }}</h1>
    <p style="margin:0 0 4px;">Hello {{ str($order->contact_name)->before(' ') }},</p>
    <p style="margin:0 0 20px;">{{ $body }}</p>

    <p style="margin:0 0 20px;padding:14px 16px;border-radius:8px;background:#FFF1C4;">
        <strong>Order:</strong> {{ $order->number }}
        @if ($stage !== \App\Models\Order::FULFILMENT_COMPLETED && $order->fulfilment === 'pickup')
            <br><strong>Pickup location:</strong> <a href="{{ \App\Models\Order::pickupMapUrl() }}" style="color:#111111;text-decoration:underline;">{{ config('shop.pickup.address') }}</a>
            <br><strong>Pickup time:</strong> {{ $order->pickupTimeLabel() }}
        @endif
    </p>

    @include('mail.html.button', ['url' => route('orders.show', $order), 'label' => 'View your order'])
@endsection
