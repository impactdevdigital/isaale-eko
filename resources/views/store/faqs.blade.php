@php
    $faqs = [
        [__('How do I place an order?'), __('Add what you need to your basket, go to checkout, choose Pickup, pick a time and pay. You will get a confirmation email with your order number.')],
        [__('Can I have my order delivered?'), $deliveryOn
            ? __('Yes, to addresses in these postal areas: :areas. Delivery costs :fee, and is free when your order is :amount or more.', ['areas' => $areas, 'fee' => $deliveryFee, 'amount' => $freeOver])
            : __('Local delivery is not available yet. Choose Pickup at checkout and collect your order at :location.', ['location' => $location])],
        [__('How does pickup work?'), __('Choose a pickup time at checkout. Your earliest time is about :minutes minutes after you order. Bring your order number or confirmation email when you collect.', ['minutes' => $pickupLead])],
        [__('What if an item is out of stock?'), __('We will offer you a substitute and you have about :minutes minutes to accept or decline it.', ['minutes' => $subWindow])],
        [__('How do I earn rewards?'), __('Sign in when you shop and you earn rewards on every order. You can see your balance and use it on your next shop from your account.')],
        [__('Something is wrong with my order. What do I do?'), __('Tell us as soon as you can. For food and perishable items please report it within :hours hours. Use the Report a problem page and the team will sort it out.', ['hours' => $perishableHours])],
        [__('How do I contact you?'), __('Use the Help & Contact page, email :email, or call :phone.', ['email' => $supportEmail, 'phone' => $supportPhone ?: __('the store')])],
    ];
@endphp
<x-layouts::store :title="__('FAQs')">
    <div class="page-container py-8 md:py-12">
        <nav aria-label="{{ __('Breadcrumb') }}" class="mb-6">
            <ol class="flex items-center gap-2 text-body-xs text-body-muted">
                <li><a href="{{ route('home') }}" class="transition-colors hover:text-ink">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-bold text-ink" aria-current="page">{{ __('FAQs') }}</li>
            </ol>
        </nav>

        <header class="mb-8 max-w-3xl border-b border-grayscale-20 pb-6">
            <h1 class="text-[32px] font-bold tracking-tight text-ink md:text-[44px]">{{ __('Frequently asked questions') }}</h1>
            <p class="mt-3 text-body-sm text-body-muted">{{ __('Quick answers about ordering, pickup, delivery and rewards.') }}</p>
        </header>

        <div class="max-w-3xl divide-y divide-grayscale-30 rounded-xl border border-grayscale-30">
            @foreach ($faqs as [$question, $answer])
                <details class="group p-5" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-[16px] font-bold text-ink">
                        {{ $question }}
                        <x-store.icon name="arrow-down" class="size-3 shrink-0 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="mt-3 text-body text-ink/90">{{ $answer }}</p>
                </details>
            @endforeach
        </div>

        <p class="mt-8 max-w-3xl text-body-sm text-body-muted">
            {{ __('Did not find your answer?') }}
            <a href="{{ route('help') }}" class="font-bold text-ink underline">{{ __('Contact us') }}</a>
            · <a href="{{ route('delivery') }}" class="font-bold text-ink underline">{{ __('Delivery & pickup') }}</a>
        </p>
    </div>
</x-layouts::store>
