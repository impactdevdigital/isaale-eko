{{-- Items and totals of one order. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:20px;margin:0 0 20px;">
    @foreach ($order->items as $item)
        <tr>
            <td style="padding:10px 0;border-bottom:1px solid #EDEDED;">
                <strong>{{ $item->name }}</strong><br>
                <span style="color:#666666;">{{ $item->variation_name ? $item->variation_name.' · ' : '' }}Qty {{ $item->quantity }}</span>
            </td>
            <td align="right" valign="top" style="padding:10px 0;border-bottom:1px solid #EDEDED;white-space:nowrap;">{{ money($item->line_total_cents) }}</td>
        </tr>
    @endforeach
    <tr><td style="padding:10px 0 2px;color:#666666;">Subtotal</td><td align="right" style="padding:10px 0 2px;">{{ money($order->subtotal_cents) }}</td></tr>
    @if ($order->discount_cents)
        <tr><td style="padding:2px 0;color:#666666;">{{ $order->discountLabel() }}</td><td align="right" style="padding:2px 0;">-{{ money($order->discount_cents) }}</td></tr>
    @endif
    <tr><td style="padding:2px 0;color:#666666;">{{ $order->fulfilment === 'pickup' ? 'Pickup' : 'Delivery' }} fee</td><td align="right" style="padding:2px 0;">{{ money($order->delivery_fee_cents) }}</td></tr>
    <tr><td style="padding:8px 0 0;font-size:17px;font-weight:bold;">Total</td><td align="right" style="padding:8px 0 0;font-size:17px;font-weight:bold;">{{ money($order->total_cents) }}</td></tr>
</table>
