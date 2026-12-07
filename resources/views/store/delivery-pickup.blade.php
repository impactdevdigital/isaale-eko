<x-layouts::store :title="__('Delivery & pickup')">
    <div class="page-container py-8 md:py-12">
        <nav aria-label="{{ __('Breadcrumb') }}" class="mb-6">
            <ol class="flex items-center gap-2 text-body-xs text-body-muted">
                <li><a href="{{ route('home') }}" class="transition-colors hover:text-ink">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-bold text-ink" aria-current="page">{{ __('Delivery & pickup') }}</li>
            </ol>
        </nav>

        <header class="mb-10 max-w-3xl border-b border-grayscale-20 pb-6">
            <h1 class="text-[32px] font-bold tracking-tight text-ink md:text-[44px]">{{ __('Delivery & pickup') }}</h1>
            <p class="mt-3 text-body-sm text-body-muted">{{ __('Order online, then collect your groceries in store or have them brought to you when delivery is available.') }}</p>
        </header>

        <div class="grid max-w-5xl gap-8 lg:grid-cols-[1fr_320px]">
            <article class="space-y-8 text-body leading-relaxed text-ink/90">
                <section id="pickup">
                    <h2 class="mb-3 text-[20px] font-bold text-ink">{{ __('Pickup in store') }}</h2>
                    <p>{{ __('Choose Pickup at checkout, pick a time that suits you and collect your order at :location. Pickup is free.', ['location' => $location]) }}</p>
                    <ul class="mt-3 list-disc space-y-1.5 pl-5">
                        <li>{{ __('Your earliest pickup time is about :minutes minutes after you order.', ['minutes' => $pickupLead]) }}</li>
                        <li>{{ __('Bring your order number or confirmation email when you collect.') }}</li>
                        <li>{{ __('If plans change, you can reschedule from the link in your confirmation email.') }}</li>
                    </ul>
                </section>

                <section id="delivery">
                    <h2 class="mb-3 text-[20px] font-bold text-ink">{{ __('Local delivery') }}</h2>
                    @if ($deliveryOn)
                        <p>{{ __('We deliver to addresses in these postal areas: :areas.', ['areas' => $areas]) }}</p>
                        <ul class="mt-3 list-disc space-y-1.5 pl-5">
                            <li>{{ __('Delivery costs :fee.', ['fee' => $deliveryFee]) }}</li>
                            <li>{{ __('Delivery is free when your order is :amount or more.', ['amount' => $freeOver]) }}</li>
                            <li>{{ __('Enter your address at checkout and we will tell you straight away if we can deliver there.') }}</li>
                        </ul>
                    @else
                        <p>{{ __('Local delivery is not available yet. Choose Pickup at checkout and we will have your order ready.') }}</p>
                    @endif
                </section>

                <section id="substitutions">
                    <h2 class="mb-3 text-[20px] font-bold text-ink">{{ __('If an item runs out') }}</h2>
                    <p>{{ __('If something is out of stock while we pack your order, we will offer a substitute. You have about :minutes minutes to accept or decline it.', ['minutes' => $subWindow]) }}</p>
                </section>

                <section id="questions" class="rounded-xl border border-grayscale-30 bg-grayscale-0 p-5 text-body-sm">
                    <h2 class="text-[18px] font-bold text-ink">{{ __('Still have a question?') }}</h2>
                    <p class="mt-2">{{ __('See our FAQs, or get in touch and the team will help.') }}</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('faqs') }}" class="inline-flex h-10 items-center rounded-full bg-brand-yellow px-5 text-[14px] font-extrabold hover:bg-brand-yellow-60">{{ __('FAQs') }}</a>
                        <a href="{{ route('help') }}" class="inline-flex h-10 items-center rounded-full border border-grayscale-40 px-5 text-[14px] font-extrabold hover:border-ink">{{ __('Contact us') }}</a>
                    </div>
                </section>
            </article>

            <aside class="h-fit rounded-xl border border-grayscale-30 p-5">
                <h2 class="text-[18px] font-bold text-ink">{{ __('Opening hours') }}</h2>
                @if ($hours->isEmpty())
                    <p class="mt-2 text-body-sm text-body-muted">{{ __('Opening hours coming soon.') }}</p>
                @else
                    <dl class="mt-3 divide-y divide-grayscale-30 text-body-sm">
                        @foreach ($hours as $row)
                            <div @class(['flex justify-between gap-4 py-2', 'font-bold text-ink' => $row['today']])>
                                <dt>{{ $row['day'] }}</dt>
                                <dd>{{ $row['time'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </aside>
        </div>
    </div>
</x-layouts::store>
