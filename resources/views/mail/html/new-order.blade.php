@extends('mail.html.layout')
@section('title', 'New order '.$order->number)
@section('preview', $order->contact_name.' ordered '.money($order->total_cents).', '.$order->paymentMethodLabel())
@section('body')
    <h1 style="margin:0 0 4px;font-size:22px;line-height:28px;">New order {{ $order->number }}</h1>
    <p style="margin:0 0 18px;color:#666666;">{{ $order->placed_at?->copy()->setTimezone(config('shop.timezone'))->format('l j M Y, g:ia') }}</p>

    @php($waiting = $order->isAwaitingETransfer())
    <p style="margin:0 0 20px;padding:12px 14px;border-radius:8px;background:{{ $waiting || $order->status !== \App\Models\Order::STATUS_PAID ? '#FFF0EC' : '#DAF4E7' }};color:{{ $waiting || $order->status !== \App\Models\Order::STATUS_PAID ? '#9B1C00' : '#007D49' }};">
        <strong>{{ $order->paymentMethodLabel() }}: {{ $order->status === \App\Models\Order::STATUS_PAID ? 'paid' : 'NOT PAID YET' }}</strong>
        @if ($waiting)<br>Check the bank for the e-Transfer, then confirm it in the orders queue.@endif
    </p>

    <p style="margin:0 0 4px;font-weight:bold;">Customer</p>
    <p style="margin:0 0 16px;">
        {{ $order->contact_name }}<br>
        {{ $order->contact_email ?: 'No email given' }}<br>
        {{ $order->contact_phone ?: 'No phone given' }}
    </p>

    <p style="margin:0 0 4px;font-weight:bold;">{{ $order->fulfilment === 'pickup' ? 'Pickup' : 'Delivery' }}</p>
    <p style="margin:0 0 16px;">
        @if ($order->fulfilment === 'pickup')
            Location: <a href="{{ \App\Models\Order::pickupMapUrl() }}" style="color:#111111;text-decoration:underline;">{{ config('shop.pickup.address') }}</a><br>
            Time: {{ $order->pickupTimeLabel() ?? 'No time chosen' }}
        @else
            {{ $order->delivery_address['street'] ?? '' }}, {{ $order->delivery_address['city'] ?? '' }} {{ $order->delivery_address['postal_code'] ?? '' }}
        @endif
    </p>

    @include('mail.html.summary')
    @include('mail.html.button', ['url' => route('admin.orders'), 'label' => 'Open the orders queue'])
@endsection
