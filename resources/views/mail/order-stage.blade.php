{{ $heading }}

Hello {!! str($order->contact_name)->before(' ') !!},

{{ $body }}

Order: {{ $order->number }}
@if ($stage !== \App\Models\Order::FULFILMENT_COMPLETED && $order->fulfilment === 'pickup')
Pickup location: {!! config('shop.pickup.address') !!}
Map: {!! \App\Models\Order::pickupMapUrl() !!}
Pickup time: {{ $order->pickupTimeLabel() }}
@endif

View your order: {{ route('orders.show', $order) }}
