A new order has been placed.

Order: {{ $order->number }}
Placed: {{ $order->placed_at?->copy()->setTimezone(config('shop.timezone'))->format('l j M Y, g:ia') }}

CUSTOMER
Name: {!! $order->contact_name !!}
Email: {!! $order->contact_email ?: 'not given' !!}
Phone: {!! $order->contact_phone ?: 'not given' !!}

PAYMENT
Method: {{ $order->paymentMethodLabel() }}
Status: {{ match (true) {
    $order->isAwaitingETransfer() => 'NOT PAID YET. Check the bank for the e-Transfer, then confirm it in the orders queue.',
    $order->status === \App\Models\Order::STATUS_PAID => 'Paid',
    default => 'Not paid yet',
} }}

ITEMS
@foreach ($order->items as $item)
- {!! $item->name !!}{!! $item->variation_name ? ' ('.$item->variation_name.')' : '' !!} × {{ $item->quantity }}: {{ money($item->line_total_cents) }}
@endforeach

Subtotal: {{ money($order->subtotal_cents) }}
@if ($order->discount_cents)
{{ $order->discountLabel() }}: -{{ money($order->discount_cents) }}
@endif
{{ $order->fulfilment === 'pickup' ? 'Pickup' : 'Delivery' }} fee: {{ money($order->delivery_fee_cents) }}
Total: {{ money($order->total_cents) }}

@if ($order->fulfilment === 'pickup')
PICKUP
{{ $order->pickup_starts_at ? \App\Livewire\Store\Checkout::windowLabel(\Carbon\CarbonImmutable::parse($order->pickup_starts_at)) : 'No time chosen' }}
@else
DELIVERY
{!! $order->delivery_address['street'] ?? '' !!}, {!! $order->delivery_address['city'] ?? '' !!} {!! $order->delivery_address['postal_code'] ?? '' !!}
@endif

Open the orders queue: {{ route('admin.orders') }}
