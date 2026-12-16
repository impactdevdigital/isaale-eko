<?php

namespace App\Models;

use App\Livewire\Store\Checkout;
use Illuminate\Support\Str;
use App\Services\Loyalty\SquareLoyalty;
use App\Services\Square\OrderSync;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** Waiting for an online payment (card or wallet). */
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    /** Confirmed; the customer pays at the counter. */
    public const STATUS_PLACED = 'placed';

    /** Confirmed and paid online. */
    public const STATUS_PAID = 'paid';

    /** The online payment was declined; the basket was kept for a retry. */
    public const STATUS_PAYMENT_FAILED = 'payment_failed';

    /** Cancelled by the customer before the store started on it. */
    public const STATUS_CANCELLED = 'cancelled';

    /** Order was not collected within the store grace period. */
    public const STATUS_UNCOLLECTED = 'uncollected';

    /** Fully refunded order. */
    public const STATUS_REFUNDED = 'refunded';

    /** Fulfilment progress of a confirmed order; null means just confirmed. */
    public const FULFILMENT_PREPARING = 'preparing';

    public const FULFILMENT_READY = 'ready';

    public const FULFILMENT_COMPLETED = 'completed';

    /** Order history tabs in the account area. */
    public const TABS = ['all' => 'All orders', 'unpaid' => 'Unpaid', 'processing' => 'Processing', 'shipped' => 'Shipped', 'returns' => 'Returns'];

    protected $guarded = [];

    protected $casts = [
        'pickup_starts_at' => 'datetime',
        'pickup_ends_at' => 'datetime',
        'delivery_address' => 'array',
        'subtotal_cents' => 'integer',
        'savings_cents' => 'integer',
        'discount_cents' => 'integer',
        'delivery_fee_cents' => 'integer',
        'total_cents' => 'integer',
        'refunded_cents' => 'integer',
        'placed_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'uncollected_at' => 'datetime',
        'fulfilled_at' => 'datetime',
        'promised_by' => 'datetime',
        'pickup_reminder_sent_at' => 'datetime',
        'pickup_overdue_reminder_sent_at' => 'datetime',
        'loyalty_points' => 'integer',
        'loyalty_points_reversed' => 'integer',
        'loyalty_reward_points' => 'integer',
        'loyalty_synced_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Order timeline: record the first status and every change after it.
        static::created(fn (Order $order) => $order->recordStatus());
        static::updated(function (Order $order) {
            if ($order->wasChanged(['status', 'fulfilment_status'])) {
                $order->recordStatus();
            }
        });

        // Square Loyalty: points are earned once the order is paid for, online or at the counter.
        static::updated(function (Order $order) {
            if ($order->wasChanged(['status', 'fulfilment_status'])) {
                app(SquareLoyalty::class)->orderChanged($order);
            }

            // Keep the Square copy of the order in step (see OrderSync).
            if ($order->wasChanged('status') && $order->status === self::STATUS_PAID && $order->payment_method === 'etransfer') {
                app(OrderSync::class)->pushPaidOutsideSquare($order);
            } elseif ($order->wasChanged(['status', 'fulfilment_status']) && $order->square_synced_at) {
                app(OrderSync::class)->pushFulfilment($order);
            }
        });
    }

    /** When the customer is collecting, or null for delivery. */
    public function pickupTimeLabel(): ?string
    {
        return $this->pickup_starts_at
            ? Checkout::windowLabel($this->pickup_starts_at->toImmutable(), $this->pickup_ends_at)
            : null;
    }

    public static function pickupMapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.urlencode('Isalee Eko, '.config('shop.pickup.address'));
    }

    /** How the order is being paid, as written in emails. */
    public function paymentMethodLabel(): string
    {
        // The same names the shopper picked from at checkout.
        return config("payments.methods.{$this->payment_method}.label") ?? Str::headline((string) $this->payment_method);
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(OrderStatusEvent::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Staff-facing name of where the order is now, for the timeline.
     * Preparing is the point the store accepts the order.
     */
    public function stageLabel(): string
    {
        $pickup = $this->fulfilment === 'pickup';

        return match (true) {
            $this->status === self::STATUS_CANCELLED => 'Cancelled',
            $this->status === self::STATUS_REFUNDED => 'Refunded',
            $this->status === self::STATUS_UNCOLLECTED => 'Uncollected',
            $this->status === self::STATUS_PAYMENT_FAILED => 'Payment declined',
            $this->status === self::STATUS_AWAITING_PAYMENT => $this->payment_method === 'etransfer' ? 'Order placed · awaiting e-Transfer' : 'Order placed · payment pending',
            $this->fulfilment_status === self::FULFILMENT_PREPARING => 'Accepted · preparing',
            $this->fulfilment_status === self::FULFILMENT_READY => $pickup ? 'Ready · awaiting pickup' : 'Ready for delivery',
            $this->fulfilment_status === self::FULFILMENT_COMPLETED => $pickup ? 'Picked up · completed' : 'Delivered · completed',
            $this->status === self::STATUS_PAID => 'Paid · new order',
            default => 'New order',
        };
    }

    public function recordStatus(): void
    {
        $this->statusEvents()->create([
            'status' => $this->status,
            'fulfilment_status' => $this->fulfilment_status,
            'label' => $this->stageLabel(),
            'user_id' => auth()->user()?->is_admin ? auth()->id() : null,
        ]);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Orders a customer sees in their history. A declined payment never
     * became an order (the basket was kept), so those attempts are hidden.
     */
    public function scopeVisibleToCustomer(Builder $query): void
    {
        $query->where('status', '!=', self::STATUS_PAYMENT_FAILED);
    }

    /**
     * Narrow the history to one of the account tabs.
     */
    public function scopeInTab(Builder $query, string $tab): void
    {
        match ($tab) {
            'unpaid' => $query->where(fn ($q) => $q
                ->where('status', self::STATUS_AWAITING_PAYMENT)
                ->orWhere(fn ($q) => $q->where('status', self::STATUS_PLACED)->where(fn ($q) => $q
                    ->whereNull('fulfilment_status')
                    ->orWhere('fulfilment_status', '!=', self::FULFILMENT_COMPLETED)))),
            'processing' => $query->whereIn('status', [self::STATUS_PLACED, self::STATUS_PAID])
                ->where(fn ($q) => $q->whereNull('fulfilment_status')->orWhere('fulfilment_status', self::FULFILMENT_PREPARING)),
            'shipped' => $query->whereIn('status', [self::STATUS_PLACED, self::STATUS_PAID])
                ->whereIn('fulfilment_status', [self::FULFILMENT_READY, self::FULFILMENT_COMPLETED]),
            // Returns aren't handled online yet.
            'returns' => $query->whereRaw('1 = 0'),
            default => null,
        };
    }

    /**
     * What the order's discount was, for receipts and Square.
     */
    public function discountLabel(): string
    {
        return match (true) {
            (bool) $this->loyalty_reward_id => 'Loyalty reward',
            (bool) $this->coupon_code => 'Coupon '.$this->coupon_code,
            (bool) $this->promotion_id => Promotion::find($this->promotion_id)?->name ?? 'Discount',
            default => 'Discount',
        };
    }

    /**
     * Placed and either paid or to be paid at the counter.
     */
    public function isConfirmed(): bool
    {
        return in_array($this->status, [self::STATUS_PLACED, self::STATUS_PAID], true);
    }

    /**
     * Still owes money: pay-at-pickup before collection, or an online
     * payment the payment service hasn't confirmed yet.
     */
    public function isUnpaid(): bool
    {
        return $this->status === self::STATUS_AWAITING_PAYMENT
            || ($this->status === self::STATUS_PLACED && $this->fulfilment_status !== self::FULFILMENT_COMPLETED);
    }

    /**
     * Customers may cancel a pay-at-pickup order until the store starts
     * preparing it, or an e-Transfer order before the money arrives.
     * Paid orders need a refund, so they go through support.
     */
    public function canBeCancelled(): bool
    {
        return ($this->status === self::STATUS_PLACED && $this->fulfilment_status === null)
            || $this->isAwaitingETransfer();
    }

    /**
     * Placed with Interac e-Transfer and waiting for staff to confirm the money arrived.
     */
    public function isAwaitingETransfer(): bool
    {
        return $this->payment_method === 'etransfer' && $this->status === self::STATUS_AWAITING_PAYMENT;
    }

    /**
     * Narrow to e-Transfer orders staff still have to confirm.
     */
    public function scopeAwaitingETransfer(Builder $query): void
    {
        $query->where('payment_method', 'etransfer')->where('status', self::STATUS_AWAITING_PAYMENT);
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * Progress steps for the order status tracker.
     *
     * @return array<int, string>
     */
    public function trackerSteps(): array
    {
        // Preparing is where the store accepts the order.
        return $this->fulfilment === 'pickup'
            ? ['Order confirmed', 'Accepted · preparing for pickup', 'Ready to collect', 'Collected']
            : ['Order confirmed', 'Accepted · preparing for delivery', 'Out for delivery', 'Delivered'];
    }

    /**
     * Index of the tracker step reached, or -1 before confirmation.
     */
    public function trackerStep(): int
    {
        if (! $this->isConfirmed()) {
            return -1;
        }

        return match ($this->fulfilment_status) {
            self::FULFILMENT_PREPARING => 1,
            self::FULFILMENT_READY => 2,
            self::FULFILMENT_COMPLETED => 3,
            default => 0,
        };
    }

    /**
     * Short shopper-facing status, e.g. in the order history.
     */
    public function statusLabel(): string
    {
        return match (true) {
            $this->status === self::STATUS_CANCELLED => 'Cancelled',
            $this->status === self::STATUS_REFUNDED => 'Refunded',
            $this->status === self::STATUS_UNCOLLECTED => 'Uncollected',
            $this->status === self::STATUS_PAYMENT_FAILED => 'Payment declined',
            $this->isAwaitingETransfer() => 'Awaiting e-Transfer',
            $this->status === self::STATUS_AWAITING_PAYMENT => 'Payment pending',
            ! $this->isConfirmed() => 'Pending confirmation',
            default => $this->trackerSteps()[$this->trackerStep()] ?? 'Processing',
        };
    }

    public function substitutionRequests(): HasMany
    {
        return $this->hasMany(SubstitutionRequest::class);
    }

    public function activeSubstitutionRequests(): HasMany
    {
        return $this->hasMany(SubstitutionRequest::class)
            ->whereIn('status', [SubstitutionRequest::STATUS_CONTACTING, SubstitutionRequest::STATUS_AWAITING_REPLY]);
    }

    public function hasPendingSubstitutions(): bool
    {
        return $this->substitutionRequests()
            ->whereIn('status', [SubstitutionRequest::STATUS_CONTACTING, SubstitutionRequest::STATUS_AWAITING_REPLY])
            ->exists();
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(OrderIssue::class);
    }

    public function activeRefundableCents(): int
    {
        return max(0, $this->total_cents - $this->refunded_cents);
    }
}
