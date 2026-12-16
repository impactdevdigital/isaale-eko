<x-layouts::store>
    <div class="page-container flex flex-col pt-6 md:pt-6">
        @if ($heroSlides)
            <x-store.banner-carousel :slides="$heroSlides" tall />
        @endif

        {{-- Your usuals: returning customers only --}}
        <livewire:store.home-usuals />

        {{-- Fresh this week --}}
        <section class="flex flex-col gap-4 pt-10 pb-2">
            <x-store.section-heading title="Fresh This Week" subtitle="Popular picks. Great prices. Real flavour." link="View all" :href="route('shop')" />
            <div class="flex snap-x gap-2.5 overflow-x-auto [scrollbar-width:none] md:grid md:grid-cols-4 md:overflow-visible lg:grid-cols-6 xl:grid-cols-7">
                @foreach ($freshThisWeek as $product)
                    <x-store.product-card :product="$product" class="w-40 shrink-0 snap-start md:w-auto" />
                @endforeach
            </div>
        </section>

        {{-- Shop ingredients by recipe --}}
        <section class="flex flex-col gap-4 pt-10 pb-2 md:pt-[55px]">
            <x-store.section-heading eyebrow="Cook by craving" title="Shop Ingredients By Recipe" subtitle="Real recipes. Real ingredients. Real home cooking." link="View more recipes" />
            <div class="flex snap-x gap-3 overflow-x-auto [scrollbar-width:none] lg:grid lg:grid-cols-3 lg:overflow-visible">
                @foreach ($recipes as $recipe)
                    <x-store.recipe-card :recipe="$recipe" class="w-[340px] shrink-0 snap-start lg:w-auto" />
                @endforeach
            </div>
        </section>

        {{-- Best Seller --}}
        <section class="flex flex-col gap-4 pt-10 pb-2">
            <x-store.section-heading title="Best Seller" subtitle="Some of the new products trend this week" link="View all" :href="route('shop', ['sort' => 'bestsellers'])" />
            {{-- Four products, the "Better Shopping Marketplace" banner, four products
                 (Figma Best Seller, nodes 1253:68168 / 1253:69588 / 1253:70590). Stacked below lg. --}}
            @php [$bestLeft, $bestRight] = $bestSellers->take(8)->values()->split(2)->pad(2, collect())->all(); @endphp
            <div class="grid gap-[22px] rounded-lg bg-surface-quiet px-4 lg:grid-cols-[310fr_280fr_310fr] lg:gap-4 xl:grid-cols-[363fr_506fr_363fr]">
                @foreach ([$bestLeft, null, $bestRight] as $group)
                    @if ($group === null)
                        <div class="relative min-h-[681px] overflow-hidden bg-[#DFDFDF]">
                            <img src="{{ asset('images/store/home/best-seller-banner.webp') }}" alt="" loading="lazy" width="433" height="576"
                                 class="pointer-events-none absolute inset-x-0 top-[44.2%] h-auto w-full max-w-none lg:top-[55.65%] xl:top-[37.58%]">
                            <div class="relative flex max-w-[460px] flex-col items-start gap-2 p-6">
                                <h3 class="text-h2-mobile font-bold text-black capitalize">Better Shopping Marketplace</h3>
                                <p class="pt-1.5 pb-4 text-[16px] leading-[26px] font-medium text-black">Find everyday products from our trusted store focused on value and reliability.</p>
                                <a href="{{ route('shop') }}" wire:navigate class="rounded-full bg-ink py-3 pr-[22px] pl-5 text-[14px] leading-[18px] font-extrabold text-white transition-opacity hover:opacity-85">Shop Now</a>
                            </div>
                        </div>
                    @elseif ($group->isNotEmpty())
                        <div class="grid grid-cols-2 content-start gap-x-[9px] gap-y-2.5 py-4">
                            @foreach ($group as $product)
                                <x-store.product-card :product="$product" />
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </section>

        @if ($promoSlides)
            <x-store.banner-carousel :slides="$promoSlides" class="mt-10" />
        @endif

        {{-- More from the shelves --}}
        <section class="flex flex-col gap-4 pt-10 pb-2">
            <x-store.section-heading title="More From The Shelves" subtitle="Everyday essentials and new things worth trying." link="Explore all products" :href="route('shop')" />
            <div class="flex snap-x gap-2.5 overflow-x-auto [scrollbar-width:none] md:grid md:grid-cols-4 md:overflow-visible lg:grid-cols-6 xl:grid-cols-7">
                @foreach ($moreFromTheShelves as $product)
                    <x-store.product-card :product="$product" class="w-40 shrink-0 snap-start md:w-auto" />
                @endforeach
            </div>
        </section>

        {{-- Shop by category --}}
        <section class="flex flex-col gap-4 pt-10 pb-2">
            <x-store.section-heading title="Shop By Category" subtitle="Everything you need, from pantry staples to everyday essentials." link="View all" :href="route('shop')" />
            <div class="grid grid-cols-3 gap-2.5 md:grid-cols-4 lg:grid-cols-8 lg:gap-[9px]">
                @foreach ($categories as $category)
                    <a href="{{ route('shop', ['category' => $category->slug]) }}" @class(['group flex flex-col overflow-hidden rounded-sm border border-grayscale-40 bg-surface pb-3 transition-colors hover:border-ink', 'max-md:hidden' => $loop->index >= 6])>
                        <img src="{{ asset($category->image).'?v=2' }}" alt="" loading="lazy" class="aspect-[152/125] w-full object-cover">
                        <span class="flex items-center justify-between gap-2 px-2.5 pt-2.5">
                            <span class="text-[11px] leading-[14px] font-bold">{{ $category->localized_name }}</span>
                            <x-store.icon name="arrow-right" class="size-[15px] shrink-0 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Shop by country --}}
        <section id="shop-by-country" class="flex scroll-mt-4 flex-col gap-4 pt-10 pb-12">
            <x-store.section-heading title="Shop By Country" subtitle="Explore authentic flavours from across Africa and the Caribbean." />
            <div class="flex snap-x gap-2 overflow-x-auto [scrollbar-width:none] md:-mr-[30px] xl:-mr-[72px]">
                @foreach ($countries as $country)
                    <a href="{{ route('shop.country', $country) }}" @class([
                        'relative isolate flex size-[170px] shrink-0 snap-start flex-col gap-2 overflow-hidden rounded-sm p-4 md:size-[260px] md:gap-4 md:p-8',
                        'bg-[#288129] text-white' => $country->theme === 'green',
                        'bg-[#F7C200] text-[#242424]' => $country->theme === 'yellow',
                    ])>
                        <img src="{{ asset($country->image) }}" alt="" loading="lazy" @class([
                            'absolute left-1 -z-10 w-[162px] md:left-1.5 md:w-[248px]',
                            'bottom-0' => $country->image_position === 'bottom',
                            'top-[85px] md:top-[130px]' => $country->image_position !== 'bottom',
                        ])>
                        <h3 class="text-[18px]/6 font-bold tracking-[-0.5px] md:text-h3 md:tracking-[-1px]">{{ $country->localized_name }}</h3>
                        <p @class(['text-[13px] leading-5 md:text-[14px]', 'text-[#F9FAFB]' => $country->theme === 'green'])>{{ $country->tagline }}</p>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Why customers return (Testimonials) --}}
        <x-store.testimonials />

        {{-- Ask Asha + community --}}
        <div class="mb-12 overflow-hidden rounded-sm">
            <section class="grid gap-6 bg-surface-hero-cream p-3.5 lg:grid-cols-[664fr_604fr] lg:gap-0">
                <img src="{{ asset('images/store/community/asha.webp?v=2') }}" alt="Asha, your grocery concierge" loading="lazy" class="aspect-[3/2] w-full rounded-xl object-cover lg:h-[440px] lg:aspect-auto">
                <div class="flex flex-col gap-2 px-4 pb-10 lg:justify-center lg:px-[52px] lg:py-[72px]">
                    <p class="text-eyebrow uppercase text-[#574B2F]">Your grocery concierge</p>
                    <h2 class="text-h2-mobile md:text-hero-mobile">Meet Asha.</h2>
                    <p class="text-[15px] leading-6 text-[#575042] md:text-[16px] md:leading-[25px]">Tell Asha what you’re cooking, who’s coming, or what you can’t find. She’ll help you build a practical shopping list from our shelves.</p>
                    <div class="flex flex-wrap gap-[7px] pt-2.5 pb-[7px]">
                        @foreach (['What can I make with plantain?', 'Do you have egusi?', 'Best rice for jollof?'] as $prompt)
                            <span aria-disabled="true" class="cursor-not-allowed rounded-full border border-[#CFC7B4] bg-surface px-[11px] py-2 text-[11px] leading-[14px] text-body-muted">{{ $prompt }}</span>
                        @endforeach
                    </div>
                    <div>
                        <span aria-disabled="true" class="inline-flex cursor-default rounded-full bg-brand-yellow py-3 pl-5 pr-[22px] text-[14px] leading-[18px] font-extrabold">{{ __('Coming soon') }}</span>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 bg-ink p-3.5 lg:grid-cols-[664fr_604fr] lg:gap-0">
                <div class="flex flex-col gap-2 px-4 pt-6 lg:px-8 lg:py-[52px]">
                    <p class="text-eyebrow uppercase text-brand-yellow">More than a store</p>
                    <h2 class="text-h2-mobile text-white md:text-hero-mobile">A Modern Market With Community At Its Heart.</h2>
                    <p class="max-w-[330px] pt-[3px] pb-4 text-[13px] leading-5 text-[#C9C9C9]">Meet local makers, taste new flavours and celebrate the cultures that make every table richer.</p>
                    <div>
                        <a href="{{ route('community') }}" wire:navigate class="inline-flex rounded-full bg-brand-yellow py-3 pl-5 pr-[22px] text-[14px] leading-[18px] font-extrabold transition-colors hover:bg-brand-yellow-60">{{ __('See what’s on') }}</a>
                    </div>
                </div>
                <img src="{{ asset('images/store/community/market.webp?v=2') }}" alt="Inside the Ìsàlèè Èkó store on Main Street" loading="lazy" class="aspect-[3/2] w-full rounded-xl object-cover lg:h-[440px] lg:aspect-auto">
            </section>
        </div>
    </div>
</x-layouts::store>
