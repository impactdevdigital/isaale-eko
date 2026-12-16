<?php

namespace App\Livewire\Store;

use App\Services\Store\StoreHours;
use Carbon\CarbonInterface;
use App\Services\Analytics;
use App\Livewire\Store\Concerns\SpendsLoyaltyReward;
use App\Models\Address;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Checkout\CheckoutProblem;
use App\Services\Checkout\DeliveryCheck;
use App\Services\Checkout\OrderReceipt;
use App\Services\Checkout\PaymentReconciler;
use App\Services\Checkout\PickupWindows;
use App\Services\Checkout\PlaceOrder;
use App\Services\Checkout\TakePayment;
use App\Services\ConsentService;
use App\Services\Promotions\PromotionEngine;
use App\Services\Square\SquareGateway;
use App\Support\Cart;
use App\Support\CartTotals;
use App\Support\Delivery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * One-page checkout (Figma 04 "Fulfilment & Order Review"): Pickup or
 * Delivery, email, slot or address, payment method and items on one page.
 * "Proceed to checkout" checks what's missing; once complete, the summary
 * shows Pay. Guests aren't asked for a code (client request): the order is
 * filed under an account for their email but they are NOT signed in, so it
 * shows in their history only after they sign in with a code later.
 * Entered details survive switching methods.
 */
#[Layout('layouts::store')]
#[Title('Checkout')]
class Checkout extends Component
{
    use SpendsLoyaltyReward;

    public string $fulfilment = 'pickup';

    /** Open dialog: slot, address or addresses. */
    public ?string $modal = null;

    // Contact (guest). Guests always check out with an email so the order can follow them to their account.
    public string $name = '';

    public string $email = '';

    public bool $marketing = false;

    /** Every order needs a phone number, so the store can reach the shopper about it. */
    public string $phone = '';

    /** A guest's details passed "Proceed to checkout"; editing them hides Pay again. */
    #[Locked]
    public bool $guestReady = false;

    // Pickup
    public ?string $slotDay = null;

    public ?string $slotStart = null;

    public ?string $pickupStart = null;

    // Delivery address form
    public string $country = 'CA';

    public string $recipient = '';

    public string $recipientPhone = '';

    public string $street = '';

    public string $city = '';

    public string $postalCode = '';

    public bool $saveToAddressBook = false;

    /** @var array<string, string|null>|null */
    public ?array $address = null;

    #[Locked]
    public ?string $addressStatus = null;

    public ?int $selectedAddressId = null;

    // Payment
    public ?string $paymentMethod = null;

    public ?string $problem = null;

    /** Set when an online payment is declined: shows the Payment Declined screen. */
    public ?string $declined = null;

    #[Locked]
    public ?int $declinedAmount = null;

    public function mount(): void
    {
        $cart = app(Cart::class);
        $lines = $cart->checkoutLines();

        if ($lines->isEmpty()) {
            $this->redirectRoute('cart');

            return;
        }

        Analytics::track('begin_checkout', [
            'currency' => config('shop.currency', 'CAD'),
            'value' => round($cart->subtotalCents($lines) / 100, 2),
            'items' => $lines->map(fn ($line) => Analytics::item($line->variation, $line->quantity))->values()->all(),
        ]);

        if ($user = Auth::user()) {
            $this->name = $user->name;
            $this->email = $user->email ?? '';

            if ($default = $user->addresses()->first()) {
                $this->useAddress($default->id);
            }

            $this->phone = (string) ($user->phone
                ?? $user->orders()->whereNotNull('contact_phone')->latest('id')->value('contact_phone')
                ?? $default?->phone);
        }
    }

    public function choose(string $fulfilment): void
    {
        $this->fulfilment = $fulfilment === 'delivery' && Delivery::enabled() ? 'delivery' : 'pickup';
        $this->problem = null;
        Analytics::track('select_fulfilment', ['method' => $this->fulfilment]);

        if ($this->paymentMethod && ! $this->paymentMethods()->contains('code', $this->paymentMethod)) {
            $this->paymentMethod = null;
        }
    }

    public function open(string $modal): void
    {
        $this->resetErrorBag();
        $this->modal = $modal;

        if ($modal === 'slot') {
            $windows = app(PickupWindows::class);
            $days = $windows->days();
            $firstOpen = $days->firstWhere('open', true);

            Analytics::track('view_pickup_slots', [
                'open_days' => $days->where('open', true)->count(),
                'available_slots' => $days->sum(fn ($day) => $windows->windowsFor($day['date'])->where('available', true)->count()),
                'first_available_in_days' => $firstOpen ? $days->search($firstOpen) : null,
            ]);

            $this->slotDay ??= $firstOpen ? $firstOpen['date']->toDateString() : null;
            $this->slotStart = $this->pickupStart;
        }

        if ($modal === 'address' && Auth::guest() && $this->recipient === '') {
            $this->recipient = $this->name;
        }
    }

    public function close(): void
    {
        // Closing keeps whatever was typed.
        $this->modal = null;
    }

    // ----- Proceed and contact verification -------------------------------------

    /**
     * "Proceed to checkout": flag anything missing. Once everything is in,
     * the summary shows Pay (no email code for guests).
     */
    public function proceed(): void
    {
        $this->resetErrorBag();
        $this->problem = null;
        $this->guestReady = false;

        if (Auth::guest()) {
            if ($this->fulfilment === 'delivery' && $this->address && trim($this->name) === '') {
                $this->name = $this->address['recipient_name'];
            }

            if (validator(['email' => $this->email], ['email' => ['required', 'email:rfc', 'max:255']])->fails()) {
                $this->addError('email', 'Enter a valid email address.');
            }

            if (trim($this->name) === '' || mb_strlen(trim($this->name)) > 120) {
                $this->addError('name', 'Enter your full name.');
            }
        }

        if (! $this->phoneIsValid()) {
            $this->addError('phone', 'Enter a phone number with area code.');
        }

        if ($this->fulfilment === 'pickup' && ! $this->pickupStart) {
            $this->addError('pickupStart', 'Choose a pickup day and time.');
        }

        if ($this->fulfilment === 'delivery' && ! $this->address) {
            $this->addError('address', 'Add a delivery address.');
        } elseif ($this->fulfilment === 'delivery' && $this->addressStatus !== 'ok') {
            $this->addError('address', 'We can’t deliver to this address. Edit it or choose Pickup.');
        }

        if (! $this->paymentMethod) {
            $this->addError('paymentMethod', 'Choose a payment method.');
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            $this->problem = 'Complete the highlighted details to continue.';

            return;
        }

        if (Auth::guest()) {
            $this->guestReady = true;
        }
    }

    /** Changing the email or name after Proceed hides Pay until Proceed is pressed again. */
    public function updatedEmail(): void
    {
        $this->guestReady = false;
    }

    public function updatedName(): void
    {
        $this->guestReady = false;
    }

    /**
     * The account the order is filed under: the signed-in shopper, or for a
     * guest the account for their email (created if new). Guests are never
     * signed in here, since their email isn't verified; they see the order in
     * their history once they sign in with a code.
     */
    private function customer(): ?User
    {
        if ($user = Auth::user()) {
            return $user;
        }

        if (! $this->guestReady) {
            return null;
        }

        $email = strtolower(trim($this->email));

        if (validator(['email' => $email], ['email' => ['required', 'email:rfc', 'max:255']])->fails() || trim($this->name) === '') {
            $this->guestReady = false;

            return null;
        }

        $user = User::firstOrCreate(['email' => $email], ['name' => trim($this->name)]);

        if ($this->marketing) {
            app(ConsentService::class)->grant('email', $user->id, $email, 'checkout', trim($this->name));
        }

        return $user;
    }

    // ----- Pickup -------------------------------------------------------------

    public function pickDay(string $date): void
    {
        $this->slotDay = CarbonImmutable::parse($date, config('shop.timezone'))->toDateString();
        $this->slotStart = null;
    }

    public function confirmSlot(): void
    {
        $window = $this->slotStart
            ? app(PickupWindows::class)->find(CarbonImmutable::parse($this->slotStart))
            : null;

        if (! $window) {
            $this->addError('slotStart', $this->slotStart ? 'This slot just filled up. Choose another time.' : 'Choose a time first.');

            return;
        }

        $this->pickupStart = $window['start']->toIso8601String();
        Analytics::track('select_pickup_slot', [
            'days_ahead' => (int) now(config('shop.timezone'))->startOfDay()->diffInDays($window['start']->startOfDay()),
            'weekday' => $window['start']->format('l'),
            'hour' => (int) $window['start']->format('G'),
        ]);
        $this->modal = null;
        $this->problem = null;
        $this->resetErrorBag('pickupStart');
    }

    // ----- Delivery -----------------------------------------------------------

    /**
     * Validate the address form, then use it straight away.
     */
    public function saveAddress(): void
    {
        $this->validate($this->addressRules(), ['recipientPhone.regex' => 'Enter a phone number with area code.']);

        if (! $this->checkAddressForm()) {
            return;
        }

        $this->confirmAddress();
        $this->modal = null;
        $this->resetErrorBag('address');
    }

    /**
     * Take the address off this order. Saved addresses stay in the address book.
     */
    public function removeAddress(): void
    {
        $this->reset('address', 'addressStatus', 'selectedAddressId');
    }

    public function useAddress(int $id): void
    {
        $address = Auth::user()?->addresses()->find($id);

        if (! $address) {
            return;
        }

        $this->selectedAddressId = $address->id;
        $this->fillAddressForm($address);
        $this->address = $address->toSnapshot();
        $this->addressStatus = app(DeliveryCheck::class)->check($this->address)['status'];
        $this->modal = null;
    }

    /**
     * Snapshot the form as the delivery address and check coverage.
     * Saving to the address book is opt-in and only for signed-in shoppers.
     */
    private function confirmAddress(): void
    {
        $this->address = [
            'recipient_name' => trim($this->recipient),
            'phone' => self::normalisePhone($this->recipientPhone),
            'street' => trim($this->street),
            'city' => trim($this->city),
            'region' => 'NB',
            'postal_code' => DeliveryCheck::normalisePostalCode($this->postalCode) ?? strtoupper(trim($this->postalCode)),
            'country' => $this->country,
        ];
        $this->addressStatus = app(DeliveryCheck::class)->check($this->address)['status'];

        if ($this->saveToAddressBook && Auth::check()) {
            $saved = Auth::user()->addresses()->updateOrCreate(
                ['street' => $this->address['street'], 'postal_code' => $this->address['postal_code']],
                $this->address,
            );
            $this->selectedAddressId = $saved->id;
        }
    }

    private function checkAddressForm(): bool
    {
        if (DeliveryCheck::normalisePostalCode($this->postalCode) === null && $this->country === 'CA') {
            $this->addError('postalCode', 'Check the postal code — Canadian codes look like E2L 4L1.');

            return false;
        }

        return true;
    }

    private function fillAddressForm(Address $address): void
    {
        $this->recipient = $address->recipient_name;
        $this->recipientPhone = $address->phone;
        $this->street = $address->street;
        $this->city = $address->city;
        $this->postalCode = $address->postal_code;
        $this->country = $address->country;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function addressRules(): array
    {
        return [
            'country' => ['required', 'in:CA'],
            'recipient' => ['required', 'string', 'max:120'],
            'recipientPhone' => ['required', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
            'street' => ['required', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:100'],
            'postalCode' => ['required', 'string', 'max:10'],
        ];
    }

    // ----- Items ----------------------------------------------------------------

    public function increment(int $variation): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($variation, $cart->quantity($variation) + 1);
        $this->dispatch('cart-updated', count: $cart->count());
    }

    public function decrement(int $variation): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($variation, max(1, $cart->quantity($variation) - 1));
        $this->dispatch('cart-updated', count: $cart->count());
    }

    // ----- Payment ------------------------------------------------------------

    /**
     * Place the order. Card and wallet payments pass the token from Square's
     * Web Payments SDK.
     */
    public function pay(?string $token = null, ?string $attempt = null): void
    {
        if ((Auth::guest() && ! $this->guestReady) || ! $this->paymentMethod || $this->paymentMethod === 'etransfer' || ! $token) {
            return;
        }

        $this->declined = null;

        // One payment at a time per shopper: a refresh or second tab can't start a parallel charge.
        $lock = Cache::lock('checkout-pay:'.(Auth::id() ?? session()->getId()), 60);

        if (! $lock->get()) {
            $this->problem = 'Your payment is already being processed. Please wait a moment.';

            return;
        }

        try {
            // An earlier card payment we never heard back about: settle it before charging again.
            if ($open = $this->openPayment()) {
                $state = app(PaymentReconciler::class)->resolve($open, sendReceipt: false);

                if ($state === PaymentReconciler::PAID) {
                    $this->finish($open->fresh());

                    return;
                }

                if ($state === PaymentReconciler::PENDING) {
                    $this->problem = 'We’re still confirming your earlier payment for order '.$open->number.'. Please don’t pay again yet. Check your email or your orders in a few minutes.';

                    return;
                }
            }

            if (! $order = $this->placeOrder()) {
                return;
            }

            Analytics::track('payment_attempted', ['payment_type' => $this->paymentMethod, 'value' => round($order->total_cents / 100, 2)]);
            $failure = app(TakePayment::class)->charge($order, $token, $attempt ?: (string) str()->ulid());

            if ($failure) {
                Analytics::track('payment_failed', ['payment_type' => $this->paymentMethod]);
                // The order isn't placed; the basket, details and slot stay as they were.
                $this->declined = $failure;
                $this->declinedAmount = $order->total_cents;

                return;
            }

            $this->finish($order);
        } finally {
            $lock->release();
        }
    }

    /**
     * This shopper's most recent card order whose payment outcome is still unknown.
     */
    private function openPayment(): ?Order
    {
        $userId = Auth::id() ?? User::where('email', strtolower(trim($this->email)))->value('id');

        return $userId
            ? PaymentReconciler::unresolved()->where('user_id', $userId)->latest('id')->first()
            : null;
    }

    /**
     * Interac e-Transfer: the order is placed straight away and waits as
     * "awaiting payment" until staff confirm the transfer arrived. The
     * shopper gets the e-Transfer details on the next page and by email.
     */
    public function placeETransferOrder(): void
    {
        if ((Auth::guest() && ! $this->guestReady) || $this->paymentMethod !== 'etransfer') {
            return;
        }

        if ($order = $this->placeOrder()) {
            Analytics::track('payment_attempted', ['payment_type' => 'etransfer', 'value' => round($order->total_cents / 100, 2)]);
            $this->finish($order);
        }
    }

    private function phoneIsValid(): bool
    {
        return (bool) preg_match('/^\+?[0-9 ()-]{10,20}$/', trim($this->phone));
    }

    private function placeOrder(): ?Order
    {
        $guest = Auth::guest();

        if (! $this->phoneIsValid()) {
            $this->addError('phone', 'Enter a phone number with area code.');
            $this->problem = 'Add your phone number so we can reach you about this order.';

            return null;
        }

        if (! $user = $this->customer()) {
            $this->problem = 'Check your email and name, then press Proceed to checkout.';

            return null;
        }

        try {
            return app(PlaceOrder::class)->handle(
                user: $user,
                contactName: $this->fulfilment === 'delivery' && $this->address ? $this->address['recipient_name'] : ($this->name ?: $user->name),
                fulfilment: $this->fulfilment,
                paymentMethod: $this->paymentMethod,
                pickupStart: $this->pickupStart ? CarbonImmutable::parse($this->pickupStart) : null,
                address: $this->fulfilment === 'delivery' ? $this->address : null,
                clearCart: false,
                guestEmail: $guest ? $user->email : null,
                contactPhone: self::normalisePhone($this->phone),
            );
        } catch (CheckoutProblem $problem) {
            // Keep the verified identity, address and slot; just explain what to fix.
            $this->problem = $problem->getMessage();

            if (str_contains($problem->getMessage(), 'slot')) {
                $this->pickupStart = null;
            }

            return null;
        }
    }

    private function finish(Order $order): void
    {
        app(Cart::class)->clear(...$order->items->pluck('product_variation_id')->all());
        $this->rememberPhone($order);
        $this->trackPurchase($order);

        // The order is placed (and paid, for cards): a mail failure mustn't turn that into an error page.
        try {
            app(OrderReceipt::class)->send($order);
        } catch (\Throwable $e) {
            report($e);
        }

        if (Auth::guest()) {
            // Lets this browser open the confirmation page without signing in.
            session()->push('guest_orders', $order->id);
        }

        session()->flash('order_placed', $order->number);

        $this->dispatch('cart-updated', count: app(Cart::class)->count());
        $this->redirectRoute('orders.show', $order);
    }

    /**
     * GA4 purchase (plus payment and reward events), fired on the order
     * confirmation page the shopper is sent to.
     */
    private function trackPurchase(Order $order): void
    {
        $currency = config('shop.currency', 'CAD');

        if ($order->status === Order::STATUS_PAID) {
            Analytics::track('payment_successful', ['payment_type' => $order->payment_method, 'value' => round($order->total_cents / 100, 2)], nextPage: true);
        }

        if ($order->loyalty_reward_id) {
            Analytics::track('reward_redeemed', ['currency' => $currency, 'value' => round($order->discount_cents / 100, 2)], nextPage: true);
        }

        Analytics::track('purchase', [
            'transaction_id' => $order->number,
            'currency' => $currency,
            'value' => round($order->total_cents / 100, 2),
            'shipping' => round(($order->delivery_fee_cents ?? 0) / 100, 2),
            'payment_type' => $order->payment_method,
            'fulfilment' => $order->fulfilment,
            'items' => $order->items->map(fn ($item) => [
                'item_id' => (string) $item->product_variation_id,
                'item_name' => $item->name,
                'item_variant' => $item->variation_name,
                'price' => round($item->unit_price_cents / 100, 2),
                'quantity' => $item->quantity,
            ])->values()->all(),
        ], nextPage: true);
    }

    /**
     * Keep a signed-in shopper's checkout phone on their account (when it
     * has none), so their Square Loyalty points show under Rewards.
     */
    private function rememberPhone(Order $order): void
    {
        $user = Auth::user();

        if ($user && ! $user->phone && $order->contact_phone && ! User::where('phone', $order->contact_phone)->exists()) {
            $user->forceFill(['phone' => $order->contact_phone])->save();
        }
    }

    public function retryPayment(): void
    {
        $this->declined = null;
    }

    public function changePaymentMethod(): void
    {
        $this->declined = null;
        $this->paymentMethod = null;
    }

    // ----- Helpers ------------------------------------------------------------

    public static function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        // North American numbers without a country code.
        return '+'.(strlen($digits) === 10 ? '1'.$digits : $digits);
    }

    private function paymentMethods()
    {
        return PaymentMethod::available($this->fulfilment)->get();
    }

    public function render()
    {
        $cart = app(Cart::class);
        $lines = $cart->lines();
        $checkoutLines = $cart->checkoutLines($lines);
        $user = Auth::user();
        $windows = app(PickupWindows::class);

        // Staff switched Delivery off while this checkout was open.
        if ($this->fulfilment === 'delivery' && ! Delivery::enabled()) {
            $this->choose('pickup');
        }

        $deliveryReady = $this->fulfilment === 'delivery' && $this->address && $this->addressStatus === 'ok';
        $fee = match (true) {
            $this->fulfilment === 'pickup' => 0,
            $deliveryReady => CartTotals::deliveryFeeFor($cart->subtotalCents($lines)),
            default => null,
        };

        $fulfilmentReady = $this->fulfilment === 'pickup' ? $this->pickupStart !== null : $deliveryReady;

        $rewardOffer = $this->rewardOffer();
        $totals = CartTotals::for($checkoutLines, $this->chosenReward($rewardOffer), $fee, $user, $user ? null : (filter_var($this->email, FILTER_VALIDATE_EMAIL) ?: null));
        app(PromotionEngine::class)->recordExposure($totals->promotion, 'checkout');

        return view('livewire.store.checkout', [
            'user' => $user,
            'checkoutLines' => $checkoutLines,
            'quantityChanged' => $lines->contains(fn ($line) => $line->notice),
            'totals' => $totals,
            'rewardOffer' => $rewardOffer,
            'paymentMethods' => $this->paymentMethods(),
            'days' => $this->modal === 'slot' ? $windows->days() : collect(),
            'windows' => $this->modal === 'slot' && $this->slotDay ? $windows->windowsFor(CarbonImmutable::parse($this->slotDay, config('shop.timezone'))) : collect(),
            'savedAddresses' => $user ? $user->addresses : collect(),
            'readyToPay' => ($user || $this->guestReady) && $this->phoneIsValid() && $fulfilmentReady && $this->paymentMethod && $checkoutLines->isNotEmpty(),
            'fulfilmentReady' => $fulfilmentReady,
            'deliveryEnabled' => Delivery::enabled(),
            'pickupLabel' => $this->pickupStart ? self::windowLabel(CarbonImmutable::parse($this->pickupStart)) : null,
            'etransfer' => config('payments.etransfer'),
            'square' => [
                'env' => SquareGateway::payments()['env'],
                'appId' => SquareGateway::payments()['app_id'],
                'locationId' => SquareGateway::payments()['location_id'],
                'method' => $this->paymentMethod,
                'amount' => $totals->total(),
                'currency' => config('shop.currency'),
                'country' => 'CA',
            ],
        ]);
    }

    /**
     * "Wednesday 7 Oct 2026 · 11:00–13:00"
     */
    public static function windowLabel(CarbonImmutable $start, ?CarbonInterface $end = null): string
    {
        $start = $start->setTimezone(config('shop.timezone'));

        // Without a saved end, a window stops at closing time if that comes first.
        if (! $end) {
            $end = $start->addHours(config('shop.pickup.window_hours'));
            $close = app(StoreHours::class)->hoursFor($start)[1] ?? null;

            if ($close && $close->greaterThan($start) && $close->lessThan($end)) {
                $end = $close;
            }
        }

        return $start->format('l j M Y').' · '.$start->format('H:i').'–'.CarbonImmutable::instance($end)->setTimezone(config('shop.timezone'))->format('H:i');
    }
}
