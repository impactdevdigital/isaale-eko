@php
    use App\Livewire\Store\ProductListing;

    $title = match (true) {
        $q !== '' => __('Search Results For “:q”', ['q' => $q]),
        $countryPage !== null => $countryPage->localized_name,
        $selectedCategory !== null => $selectedCategory->localized_name,
        default => __('All Products'),
    };

    $description = match (true) {
        $countryPage !== null => __('Explore flavours and favourites from :country.', ['country' => $countryPage->localized_name]),
        default => __('From everyday staples to special finds, discover food that brings us closer.'),
    };

    $crumb = match (true) {
        $q !== '' => __('Search results for “:q”', ['q' => $q]),
        $countryPage !== null => $countryPage->localized_name,
        $selectedCategory !== null => $selectedCategory->localized_name,
        default => null,
    };
@endphp

<div class="page-container pt-6 pb-16 md:pt-10">
    @if ($noSearchResults)
        {{-- Search with nothing to show: full-width empty state --}}
        <section class="mx-auto flex max-w-[520px] flex-col items-center py-10 text-center md:py-16">
            <img src="{{ asset('images/store/illustrations/no-results.webp') }}" alt="" class="w-[300px]">
            <h1 class="mt-8 text-h2-mobile md:text-h2">{{ __('There Were No Search Results For :q', ['q' => $q]) }}</h1>
            <p class="mt-3 text-lead-mobile font-normal text-body-muted md:text-lead">{{ __('Check your spelling for typing errors and keyword') }}</p>
            <div class="mt-6 flex w-full flex-col gap-2.5 sm:flex-row">
                <span aria-disabled="true" class="flex h-[42px] flex-1 cursor-not-allowed items-center justify-center rounded-full bg-grayscale-30 text-[14px] font-extrabold text-grayscale-60">{{ __('Ask Asha') }} · {{ __('Coming soon') }}</span>
                <a href="{{ route('shop') }}" wire:navigate class="flex h-[42px] flex-1 items-center justify-center gap-2 rounded-full border border-grayscale-40 text-[14px] font-extrabold transition-colors hover:border-ink">
                    {{ __('Show all products') }} <x-store.icon name="arrow-right" />
                </a>
            </div>
        </section>
    @else
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-[11px] leading-[14px] font-semibold text-body-muted">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('home') }}" class="hover:text-ink">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li>
                    @if ($crumb)
                        <a href="{{ route('shop') }}" wire:navigate class="hover:text-ink">{{ __('Shop') }}</a>
                    @else
                        <span class="font-bold text-ink" aria-current="page">{{ __('Shop') }}</span>
                    @endif
                </li>
                @if ($crumb)
                    <li aria-hidden="true">/</li>
                    <li class="font-bold text-ink" aria-current="page">{{ $crumb }}</li>
                @endif
            </ol>
        </nav>

        <div x-data="{ filtersOpen: false }" class="mt-6 flex flex-col gap-8 lg:mt-9 lg:flex-row lg:gap-12">
            {{-- Filters: their own scroll area, pinned under the header while the products scroll --}}
            <aside class="lg:sticky lg:top-[calc(var(--header-h,0px)+1.5rem)] lg:max-h-[calc(100vh-var(--header-h,0px)-3rem)] lg:w-60 lg:shrink-0 lg:self-start lg:overflow-y-auto lg:overscroll-contain lg:pr-2 lg:[scrollbar-width:thin]">
                <div class="flex items-stretch gap-2 lg:hidden">
                    <button type="button" @click="filtersOpen = ! filtersOpen" :aria-expanded="filtersOpen"
                            class="flex min-w-0 flex-1 items-center justify-between rounded-sm border border-grayscale-40 px-4 py-3 text-[14px] font-bold">
                        {{ __('Filter products') }}
                        <x-store.icon name="arrow-down" class="size-3 transition-transform" x-bind:class="filtersOpen && 'rotate-180'" />
                    </button>
                    {{-- Always in reach on a phone while any filter is on --}}
                    @if ($this->hasFilters())
                        <button type="button" wire:click="clearFilters" class="shrink-0 rounded-sm border-2 border-ink px-3 text-[13px] font-extrabold leading-4 transition-colors hover:bg-ink hover:text-white">{{ __('Clear all filters') }}</button>
                    @endif
                </div>

                <div x-show="filtersOpen" x-cloak class="mt-4 max-h-[60vh] overflow-y-auto overscroll-contain lg:mt-0 lg:!block lg:max-h-none lg:overflow-visible">
                    {{-- Desktop: the title and Clear all sit together at the top, so it never scrolls out of sight --}}
                    <div class="sticky top-0 z-10 -mx-1 hidden items-center justify-between gap-2 bg-surface px-1 pb-6 lg:flex">
                        <p class="text-[14px] leading-[18px] font-bold">{{ __('Filter products') }}</p>
                        @if ($this->hasFilters())
                            <button type="button" wire:click="clearFilters" class="shrink-0 rounded-full border-2 border-ink px-3 py-1 text-[13px] font-extrabold leading-4 transition-colors hover:bg-ink hover:text-white">{{ __('Clear all filters') }}</button>
                        @endif
                    </div>

                    @if ($categoryTree->isNotEmpty())
                        <x-store.filter-group title="Category">
                            @foreach ($categoryTree as $group)
                                <x-store.filter-option name="category" :value="$group->slug" :label="$group->localized_name" />
                                @if ($group->children->isNotEmpty())
                                    <div class="flex flex-col gap-1.5 pl-5">
                                        @foreach ($group->children as $child)
                                            <x-store.filter-option name="category" :value="$child->slug" :label="$child->localized_name" />
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach
                        </x-store.filter-group>
                    @endif

                    @if ($countries->isNotEmpty())
                        <x-store.filter-group title="Country">
                            @foreach ($countries as $option)
                                <x-store.filter-option name="country" :value="$option->slug" :label="$option->localized_name" :flag="$option->flagUrl()" />
                            @endforeach
                        </x-store.filter-group>
                    @endif

                    <x-store.filter-group title="Price range">
                        @foreach (ProductListing::PRICES as $value => [$label])
                            <x-store.filter-option name="price" :value="$value" :label="__($label)" />
                        @endforeach
                    </x-store.filter-group>

                    <x-store.filter-group title="Availability">
                        <x-store.filter-option name="availability" value="in-stock" :label="__('In stock')" />
                        <x-store.filter-option name="availability" value="low-stock" :label="__('Low stock')" />
                        <x-store.filter-option name="availability" value="out-of-stock" :label="__('Out of stock')" />
                    </x-store.filter-group>

                    <div class="sticky bottom-0 -mx-1 mt-7 bg-surface px-1 pt-3 pb-2">
                        <button type="button" wire:click="clearFilters" class="w-full rounded-full border-2 border-ink px-4 py-2 text-[16px] leading-6 font-extrabold transition-colors hover:bg-ink hover:text-white">{{ __('Clear all filters') }}</button>
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col gap-8">
                @if ($countryPage)
                    <x-store.country-banner :country="$countryPage" />

                    @if ($popular->isNotEmpty())
                        <x-store.product-row :title="'Popular '.($countryPage->demonym ?? $countryPage->name).' Favourites'" :products="$popular" />
                    @endif
                @else
                    <x-store.shop-banner :country="$filterCountry" :category="$selectedCategory" />
                @endif

                <section class="flex flex-col gap-6" wire:loading.class="opacity-60" aria-live="polite">
                    <div class="flex flex-col gap-4">
                        <div class="flex items-end justify-between gap-4">
                            <div class="flex flex-col gap-1">
                                <h1 class="text-h2-mobile md:text-h2">{{ $title }}</h1>
                                <p class="text-lead-mobile font-normal text-body-muted md:text-lead">{{ $description }}</p>
                            </div>
                            <x-store.pager :paginator="$products" class="hidden sm:flex" />
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <x-store.sort-menu :sorts="ProductListing::SORTS" :current="$sort" />
                            {{-- Desktop: Clear all filters right beside the results, so it is never hidden in the filter panel. --}}
                            @if ($this->hasFilters())
                                <button type="button" wire:click="clearFilters" class="hidden h-9 items-center gap-2 rounded-full border-2 border-ink px-4 text-[14px] font-extrabold leading-4 transition-colors hover:bg-ink hover:text-white lg:inline-flex">
                                    <x-store.icon name="close" class="size-3" />
                                    {{ __('Clear all filters') }}
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($products->isEmpty())
                        <div class="flex flex-col items-start gap-3 rounded-sm border border-dashed border-grayscale-40 p-8">
                            <p class="text-h4">{{ __('No products match these filters.') }}</p>
                            <p class="text-body text-body-muted">{{ __('Try another category or price range, or clear the filters to see everything.') }}</p>
                            <button type="button" wire:click="clearFilters" class="rounded-full border border-ink px-4 py-2 text-button-sm">{{ __('Clear all filters') }}</button>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4 lg:gap-4 xl:grid-cols-5">
                            @foreach ($products as $product)
                                <x-store.product-card :product="$product" wire:key="product-{{ $product->id }}" />
                            @endforeach
                        </div>

                        <x-store.pager :paginator="$products" class="self-end" />
                    @endif
                </section>
            </div>
        </div>
    @endif
</div>
