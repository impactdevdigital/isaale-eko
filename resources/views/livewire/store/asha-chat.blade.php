{{-- Asha chat, from the Figma "Asha" section (node 1180:72475, e.g. 1180:72526 and 1180:73336). --}}
@php
    $avatar = asset('images/store/community/asha-avatar.webp?v=2');
    $field = 'w-full rounded-[4px] border border-[#DEDEDE] bg-surface px-3 text-[16px] text-ink focus:border-ink focus:outline-none';
    $first = str((string) auth()->user()?->name)->before(' ')->toString();
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
@endphp

<div x-data="{
        open: false, vh: null, top: 0, seen: 0, atBottom: true,
        {{-- Phones: size the panel to the visible area so the keyboard and the browser bar never hide the input. --}}
        fit() {
            const v = window.visualViewport;
            if (! this.open || ! v || window.innerWidth >= 640) { this.vh = null; return }
            const vh = Math.round(v.height), top = Math.round(v.offsetTop);
            if (vh === this.vh && top === this.top) return;
            this.vh = vh; this.top = top;
            if (this.atBottom) this.$nextTick(() => { const h = this.$refs.history; if (h) h.scrollTop = h.scrollHeight });
        },
        track() { const h = this.$refs.history; if (h) this.atBottom = h.scrollTop + h.clientHeight >= h.scrollHeight - 40 },
        {{-- A new shopper message scrolls to the bottom; a new Asha answer scrolls to its start, so long answers are read from the top. --}}
        down(force = false) {
            this.$nextTick(() => {
                const h = this.$refs.history; if (! h) return;
                const msgs = h.querySelectorAll('[data-msg]');
                if (! force && msgs.length === this.seen) return;
                this.seen = msgs.length;
                const last = msgs[msgs.length - 1];
                if (last && last.hasAttribute('data-bot') && last.offsetHeight > h.clientHeight - 90) {
                    h.scrollTop = last.getBoundingClientRect().top - h.getBoundingClientRect().top + h.scrollTop - 8;
                } else { h.scrollTop = h.scrollHeight }
            });
        }
     }"
     x-init="down(true); new MutationObserver(() => down()).observe($refs.history, { childList: true, subtree: true }); fit(); window.visualViewport?.addEventListener('resize', () => fit()); window.visualViewport?.addEventListener('scroll', () => fit()); $watch('open', v => document.documentElement.classList.toggle('overflow-hidden', v && window.innerWidth < 640))"
     @cart-open.window="open = false"
     @keydown.escape.window="open = false">

    {{-- Launcher --}}
    <button type="button" x-show="! open" @click="open = true; fit(); down(true)" class="group fixed right-4 bottom-4 z-30 md:right-6 md:bottom-6" aria-label="{{ __('Ask Asha, your grocery concierge') }}">
        <span class="absolute -left-px bottom-1.5 size-5 bg-brand-yellow-70 [clip-path:polygon(0_100%,100%_0,100%_100%)] md:bottom-2" aria-hidden="true"></span>
        <img src="{{ $avatar }}" alt="" class="relative size-16 rounded-full border-2 border-brand-yellow-70 bg-brand-yellow shadow-[0_5px_20px_rgb(0_0_0/0.23)] transition-transform group-hover:scale-105 md:size-[90px]">
    </button>

    <section x-show="open" x-cloak aria-label="{{ __('Ask Asha') }}"
             :style="vh ? { height: vh + 'px', top: top + 'px', bottom: 'auto' } : {}"
             class="fixed inset-0 z-40 flex flex-col gap-2 bg-surface p-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] sm:inset-auto sm:right-4 sm:bottom-4 sm:h-[min(760px,calc(100dvh-2rem))] sm:w-[440px] sm:gap-4 sm:rounded-[32px] sm:pb-5 sm:border sm:border-[#DEDEDE] sm:p-5 sm:shadow-[0_12px_40px_rgb(0_0_0/0.18)]">

        <header class="flex items-center gap-3">
            <img src="{{ $avatar }}" alt="" class="size-10 rounded-full bg-brand-yellow object-cover">
            <div class="flex-1">
                <h2 class="text-[16px] leading-5 font-semibold text-[#0F1724]">Asha</h2>
                <p class="flex items-center gap-1 text-[12px] leading-[15px] text-[#97A6B8]"><span class="size-2 rounded-full bg-[#10B981]"></span>{{ __('Online • Ready to assist') }}</p>
            </div>
            <button type="button" wire:click="clear" class="flex h-10 items-center gap-1.5 rounded-full border border-[#DEDEDE] px-3 text-[12px] font-extrabold sm:h-[34px]">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-3.5" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2m-8 0 1 12h8l1-12" /></svg>{{ __('Clear') }}
            </button>
            <button type="button" @click="open = false; vh = null" class="flex size-10 items-center justify-center rounded-full border border-[#DEDEDE] sm:size-[34px]" aria-label="{{ __('Close') }}"><x-store.icon name="close" class="size-4" /></button>
        </header>

        <div x-ref="history" @scroll.passive="track()" class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto overscroll-contain rounded-2xl border border-[#DEDEDE] bg-[#FAFAFA] px-2 py-4 sm:rounded-3xl sm:px-3 sm:py-5" aria-live="polite">
            <p class="text-center text-[12px] font-medium text-[#97A6B8]">{{ __('Today') }}</p>
            <p class="-mt-2 text-center text-[11px] leading-[14px] text-body-muted sm:hidden">{{ __('Asha is an AI and can make mistakes. Check allergy information on the packaging and confirm important details with the store.') }}</p>

            <div class="flex items-start gap-2 sm:gap-2.5">
                <img src="{{ $avatar }}" alt="" class="size-7 shrink-0 rounded-full bg-brand-yellow object-cover sm:size-8">
                <p class="flex-1 rounded-[4px] bg-[#FFE994] p-3 text-[15px] leading-5 text-[#0F1724] sm:p-3.5 sm:text-[14px] sm:leading-[17px]">{{ $first ? __('Hello :name!', ['name' => $first]) : __('Hello!') }} 👋 {{ __('I’m Asha, your intelligent shopper. How can I help you today?') }}</p>
            </div>

            @foreach ($messages as $i => $message)
                @if ($message['from'] === 'shopper')
                    <p wire:key="asha-m{{ $i }}" data-msg class="ml-10 self-end whitespace-pre-line rounded-[4px] bg-ink p-3 text-[15px] leading-5 text-white sm:ml-12 sm:p-3.5 sm:text-[14px] sm:leading-[17px]">{{ $message['text'] }}</p>
                @else
                    @php($shown = collect($message['products'] ?? [])->map(fn ($id) => $products->get($id))->filter())
                    <div wire:key="asha-m{{ $i }}" data-msg data-bot class="flex items-start gap-2 sm:gap-2.5">
                        <img src="{{ $avatar }}" alt="" class="size-7 shrink-0 rounded-full bg-brand-yellow object-cover sm:size-8">
                        <div class="flex min-w-0 flex-1 flex-col gap-3 rounded-[4px] bg-[#FFE994] p-2.5 text-[15px] leading-5 text-[#0F1724] sm:p-3.5 sm:text-[14px] sm:leading-[17px]">
                            <p class="whitespace-pre-line">{{ $message['text'] }}</p>

                            @if ($shown->isNotEmpty())
                                <div class="flex flex-col gap-3 rounded-md bg-surface p-2.5 sm:p-3">
                                    <div class="flex snap-x gap-2 overflow-x-auto pb-1">
                                        @foreach ($shown as $product)
                                            @php($sizes = $product->variations->filter->isOrderable()->sortBy('price_cents')->values())
                                            @php($pick = $sizes->firstWhere('id', $product->defaultVariation?->id) ?? $sizes->first())
                                            @php($wasAdded = $sizes->pluck('id')->intersect($added)->isNotEmpty())
                                            <article wire:key="asha-p{{ $i }}-{{ $product->id }}" x-data="{ v: {{ $pick?->id ?? 0 }}, prices: @js($sizes->mapWithKeys(fn ($s) => [$s->id => money($s->price_cents)])) }"
                                                     class="flex w-[168px] shrink-0 snap-start sm:w-[160px] flex-col overflow-hidden rounded-sm border border-grayscale-40 bg-surface">
                                                <a href="{{ route('product', $product) }}" class="block aspect-[5/4] border-b border-[#EDEDED]">
                                                    <img src="{{ asset($product->image) }}" alt="" loading="lazy" @class(['size-full object-cover', 'opacity-40' => ! $pick])>
                                                </a>
                                                <div class="flex flex-1 flex-col gap-1.5 p-2.5">
                                                    <a href="{{ route('product', $product) }}" class="text-[12px] leading-4 font-extrabold capitalize hover:underline">{{ $product->localized_name }}</a>
                                                    @if ($sizes->count() > 1)
                                                        <div class="flex flex-wrap gap-1" role="radiogroup" aria-label="{{ __('Size') }}">
                                                            @foreach ($sizes as $size)
                                                                <button type="button" role="radio" @click="v = {{ $size->id }}" :aria-checked="v === {{ $size->id }}"
                                                                        :class="v === {{ $size->id }} ? 'border-ink bg-ink text-white' : 'border-grayscale-40 bg-surface'"
                                                                        class="rounded-full border px-2.5 py-1 text-[11px] font-bold sm:px-2 sm:py-0.5 sm:text-[10px]">{{ ($size->name ?: __('Standard')).' · '.money($size->price_cents) }}</button>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if ($pick)
                                                        <p class="mt-auto text-[16px] font-extrabold text-price-40" x-text="prices[v]">{{ money($pick->price_cents) }}</p>
                                                        <button type="button" @click="$wire.addItem(v)" class="flex h-10 items-center justify-center gap-1.5 rounded-full border border-ink text-[12px] font-extrabold hover:bg-ink hover:text-white sm:h-8 sm:text-[11px]">
                                                            <x-store.icon :name="$wasAdded ? 'check' : 'bag'" class="size-3" />
                                                            {{ $wasAdded ? __('Added · add more') : __('Add to cart') }}
                                                        </button>
                                                    @else
                                                        <p class="mt-auto text-[11px] font-bold text-body-muted">{{ __('Out of stock') }}</p>
                                                    @endif
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                    @php($ids = $shown->map(fn ($p) => ($p->variations->firstWhere('id', $p->defaultVariation?->id) ?? $p->variations->filter->isOrderable()->sortBy('price_cents')->first()))->filter(fn ($v) => $v?->isOrderable())->pluck('id')->values())
                                    @if ($ids->count() > 1)
                                        <button type="button" wire:click="addAll(@js($ids))" class="flex h-11 items-center justify-center gap-2 rounded-full bg-ink text-[13px] font-extrabold text-white sm:h-[34px] sm:text-[12px]">
                                            <x-store.icon name="plus" class="size-3.5" />{{ __('Add all :count items', ['count' => $ids->count()]) }}
                                        </button>
                                    @endif
                                </div>
                            @endif

                            @if (! empty($message['store']))
                                <div class="flex flex-col gap-2 rounded-md bg-surface p-3 sm:p-4">
                                    <p class="text-[16px] font-extrabold">Ìsàlèè Èkó</p>
                                    <p class="flex gap-2"><x-store.icon name="location" class="size-4 shrink-0" />333 Main St, Saint John, NB E2K 1J1</p>
                                    <p class="flex gap-2"><x-store.icon name="phone" class="size-4 shrink-0" />{{ \App\Models\Setting::get('support_phone', '+1 506-333-7474') }}</p>
                                    <p class="pt-1 font-extrabold">{{ __('Opening hours') }}</p>
                                    <dl class="divide-y divide-[#EDEDED] text-[12px]">
                                        @foreach ($hours as $hour)
                                            <div class="flex justify-between py-1.5">
                                                <dt>{{ __($days[$hour->weekday]) }}</dt>
                                                <dd>{{ $hour->is_closed || ! $hour->opens_at ? __('Closed') : \Carbon\Carbon::parse($hour->opens_at)->format('g:ia').' - '.\Carbon\Carbon::parse($hour->closes_at)->format('g:ia') }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                    <a href="https://maps.google.com/?cid=17562637912881559253" target="_blank" rel="noopener" class="flex h-11 items-center justify-center rounded-full bg-ink text-[13px] font-extrabold text-white sm:h-[34px] sm:text-[12px]">{{ __('Get directions') }}</a>
                                </div>
                            @endif

                            @if ($card = $message['recipe'] ?? null)
                                <div class="flex flex-col gap-3 rounded-md bg-surface p-2.5 sm:p-3"
                                     x-data="{ picked: [], base: {{ (int) $card['total'] }}, budget: {{ (int) ($card['budget'] ?? 0) }}, cents: @js(collect($card['lines'])->where('optional', true)->whereNotNull('variation')->mapWithKeys(fn ($l) => [$l['variation'] => (int) $l['cents']])),
                                              fmt: new Intl.NumberFormat(@js(str_replace('_', '-', app()->getLocale() === 'fr' ? 'fr_CA' : 'en_CA')), { style: 'currency', currency: @js(config('shop.currency', 'CAD')) }),
                                              get fits() { return this.total <= this.budget }, get total() { return this.base + this.picked.reduce((sum, id) => sum + (this.cents[id] || 0), 0) } }">
                                    <a href="{{ $card['url'] }}" class="flex items-center gap-3">
                                        @if ($card['image'])
                                            <img src="{{ asset($card['image']) }}" alt="" class="size-14 shrink-0 rounded-md object-cover">
                                        @endif
                                        <span>
                                            <span class="block text-[15px] font-extrabold hover:underline">{{ $card['title'] }}</span>
                                            <span class="text-[12px] text-body-muted">{{ trans_choice('{1} Serves 1|[2,*] Serves :count', $card['people'], ['count' => $card['people']]) }}</span>
                                        </span>
                                    </a>

                                    @if ($card['budget'])
                                        @php($fits = $card['total'] <= $card['budget'])
                                        <div @class(['rounded-md px-3 py-2 text-[12px] leading-4', 'bg-[#DAF4E7] text-[#007D49]' => $fits, 'bg-[#FFF0EC] text-[#B42309]' => ! $fits])
                                             :class="{ 'bg-[#DAF4E7] text-[#007D49]': fits, 'bg-[#FFF0EC] text-[#B42309]': ! fits }">
                                            <p class="font-extrabold">{{ __('Your budget: :amount', ['amount' => money($card['budget'])]) }}</p>
                                            {{-- Follows the ticked extras: the same wording, worked out in the browser. --}}
                                            <p x-show="fits" @if (! $fits) x-cloak @endif x-text="@js(__('These ingredients come to :total, leaving :left.')).replace(':total', fmt.format(total / 100)).replace(':left', fmt.format((budget - total) / 100))">{{ __('These ingredients come to :total, leaving :left.', ['total' => money($card['total']), 'left' => money(max(0, $card['budget'] - $card['total']))]) }}</p>
                                            <p x-show="! fits" @if ($fits) x-cloak @endif x-text="@js(__('These ingredients come to :total, :over over. Leave out optional items, cook for fewer people, or see Build My Basket in your basket for swaps.')).replace(':total', fmt.format(total / 100)).replace(':over', fmt.format((total - budget) / 100))">{{ __('These ingredients come to :total, :over over. Leave out optional items, cook for fewer people, or see Build My Basket in your basket for swaps.', ['total' => money($card['total']), 'over' => money(max(0, $card['total'] - $card['budget']))]) }}</p>
                                            @if ($card['cheaper'])
                                                <p class="mt-1">{{ __('I picked our lower-priced options (usual choice: :usual).', ['usual' => money($card['usual_total'])]) }}</p>
                                            @endif
                                        </div>
                                    @endif

                                    <ul class="divide-y divide-[#EDEDED] text-[13px] leading-4">
                                        @foreach ($card['lines'] as $line)
                                            <li class="flex items-center justify-between gap-3 py-2">
                                                @if ($line['optional'] && $line['variation'] && ! isset($card['added']))
                                                    <label class="flex flex-1 cursor-pointer items-center gap-3">
                                                        <input type="checkbox" value="{{ $line['variation'] }}" x-model.number="picked" class="size-5 shrink-0 rounded-[4px] border-[#DEDEDE] accent-[#0F1724]">
                                                        <span>
                                                            <span class="block font-bold">{{ $line['ingredient'] }} <span class="font-normal text-body-muted">({{ __('optional') }})</span></span>
                                                            <span class="text-[11px] text-body-muted">{{ $line['quantity'].' × '.$line['name'] }}</span>
                                                        </span>
                                                    </label>
                                                @else
                                                <span>
                                                    <span class="block font-bold">{{ $line['ingredient'] }}@if ($line['optional']) <span class="font-normal text-body-muted">({{ __('optional') }})</span>@endif</span>
                                                    <span class="text-[11px] text-body-muted">{{ $line['name'] ? $line['quantity'].' × '.$line['name'] : __('Not in stock right now') }}</span>
                                                </span>
                                                @endif
                                                <span class="shrink-0 font-extrabold text-price-40">{{ $line['variation'] ? money($line['cents']) : '' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="flex justify-between text-[14px] font-extrabold"><span x-text="picked.length ? @js(__('Total (with extras you picked)')) : @js(__('Total (required items)'))">{{ __('Total (required items)') }}</span><span x-text="fmt.format(total / 100)">{{ money($card['total']) }}</span></p>

                                    @if (isset($card['added']))
                                        <p class="rounded-md bg-[#DAF4E7] px-3 py-2 text-[12px] font-bold text-[#007D49]" role="status">{{ trans_choice('{0} Nothing could be added, the items are out of stock.|{1} Added 1 item to your basket.|[2,*] Added :count items to your basket.', $card['added'], ['count' => $card['added']]) }}</p>
                                    @else
                                        <button type="button" @click="$wire.addRecipe({{ $i }}, picked)" wire:loading.attr="disabled" class="flex h-11 items-center justify-center gap-2 rounded-full bg-ink text-[13px] font-extrabold text-white disabled:opacity-60 sm:h-[34px] sm:text-[12px]">
                                            <x-store.icon name="plus" class="size-3.5" />{{ __('Add ingredients to cart') }}
                                        </button>
                                    @endif
                                </div>
                            @elseif (! empty($message['budget']))
                                <p class="rounded-md bg-surface px-3 py-2 text-[12px] font-bold">{{ __('Build My Basket is on: :amount. Your basket shows what is left as you shop.', ['amount' => money($message['budget'])]) }}</p>
                            @endif

                            @if ($account = $message['account'] ?? null)
                                <div class="flex flex-col gap-1.5 rounded-md bg-surface p-3 text-[13px]">
                                    <p>{{ $account['text'] }}</p>
                                    <a href="{{ $account['url'] }}" class="font-extrabold underline">{{ $account['label'] }}</a>
                                </div>
                            @endif

                            @foreach (array_filter([$message['order'] ?? null, ...($message['orders'] ?? [])]) as $order)
                                <div class="flex flex-col gap-1.5 rounded-md bg-surface p-3 text-[13px] sm:p-4">
                                    <p class="text-[15px] font-extrabold">{{ __('Order :number', ['number' => $order['number']]) }}</p>
                                    <p><span class="text-body-muted">{{ __('Status') }}:</span> <strong>{{ __($order['stage']) }}</strong></p>
                                    @if ($order['pickup'])
                                        <p><span class="text-body-muted">{{ __('Pickup') }}:</span> {{ $order['pickup'] }}</p>
                                    @endif
                                    <p><span class="text-body-muted">{{ __('Items') }}:</span> {{ $order['items'] }} · {{ money($order['total']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach

            <p wire:loading wire:target="send" class="ml-9 text-[13px] text-[#97A6B8] sm:ml-10">{{ __('Asha is typing…') }}</p>

            @if ($offer)
                <div class="ml-9 flex gap-2 sm:ml-10">
                    <button type="button" wire:click="acceptOffer" class="h-11 flex-1 rounded-full bg-ink text-[13px] font-extrabold text-white sm:h-[34px] sm:text-[12px]">{{ __('Yes, contact the team') }}</button>
                    <button type="button" wire:click="declineOffer" class="h-11 flex-1 rounded-full border border-[#DEDEDE] bg-surface text-[13px] font-extrabold sm:h-[34px] sm:text-[12px]">{{ __('No, thanks') }}</button>
                </div>
            @endif

            @if ($pendingOrder)
                <form wire:submit="checkOrder" class="ml-9 flex flex-col gap-2 rounded-md border sm:ml-10 border-[#DEDEDE] bg-surface p-3" novalidate>
                    <p class="text-[13px] leading-4">{{ __('To keep your order private, enter the email address you used for order :number.', ['number' => $pendingOrder]) }}</p>
                    <div class="flex gap-2">
                        <input type="email" wire:model="orderEmail" autocomplete="email" placeholder="{{ __('Email address') }}" aria-label="{{ __('Email address') }}" class="{{ $field }} h-11 min-w-0 flex-1 sm:h-10">
                        <button type="submit" class="h-11 shrink-0 rounded-full bg-ink px-5 text-[13px] font-extrabold text-white sm:h-10 sm:px-4 sm:text-[12px]">{{ __('Check') }}</button>
                    </div>
                    @error('orderEmail') <p class="text-body-xs text-price-40">{{ $message }}</p> @enderror
                </form>
            @endif

            @if ($handover)
                <div data-msg data-bot class="flex items-start gap-2 sm:gap-2.5">
                    <img src="{{ $avatar }}" alt="" class="size-7 shrink-0 rounded-full bg-brand-yellow object-cover sm:size-8">
                    <div class="flex min-w-0 flex-1 flex-col gap-3 rounded-[4px] bg-[#FFE994] p-2.5 text-[15px] leading-5 text-[#0F1724] sm:p-3.5 sm:text-[14px] sm:leading-[17px]">
                        <p>{{ __('Please share a few details so the Ìsàlèè Èkó team can help you quickly.') }}</p>
                        <form wire:submit="escalate" class="flex flex-col gap-3 rounded-md bg-surface p-3 sm:p-4" novalidate>
                            <div class="flex items-center gap-3">
                                <span class="flex size-11 shrink-0 items-center justify-center bg-brand-yellow">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="size-5" aria-hidden="true"><path d="M4 13v-1a8 8 0 0 1 16 0v1M4 13h3v5H5a1 1 0 0 1-1-1v-4Zm16 0h-3v5h2a1 1 0 0 0 1-1v-4Z" /></svg>
                                </span>
                                <div>
                                    <p class="text-[16px] font-extrabold">{{ __('Contact Our Team') }}</p>
                                    <p class="text-[12px] text-body-muted">{{ __('Send a message to Ìsàlèè Èkó') }}</p>
                                </div>
                            </div>

                            @guest
                                <input type="text" wire:model="name" placeholder="{{ __('Your name') }}" aria-label="{{ __('Your name') }}" autocomplete="name" class="{{ $field }} h-11">
                                @error('name') <p class="text-body-xs text-price-40">{{ $message }}</p> @enderror
                                <input type="email" wire:model="email" placeholder="{{ __('Your email address') }}" aria-label="{{ __('Your email address') }}" autocomplete="email" class="{{ $field }} h-11">
                            @endguest
                            @error('email') <p class="text-body-xs text-price-40">{{ $message }}</p> @enderror

                            <label class="flex flex-col gap-1.5">
                                <span>{{ __('What’s your enquiry about?') }} <span class="text-price-40">*</span></span>
                                <select wire:model="topic" class="{{ $field }} h-11">
                                    <option value="">{{ __('Select a topic') }}</option>
                                    @foreach (\App\Livewire\Store\AshaChat::TOPICS as $value => $label)
                                        <option value="{{ $value }}">{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @error('topic') <p class="text-body-xs text-price-40">{{ $message }}</p> @enderror

                            <label class="flex flex-col gap-1.5">
                                <span>{{ __('Tell us more') }} <span class="text-price-40">*</span></span>
                                <textarea wire:model="details" rows="3" maxlength="2000" placeholder="{{ __('Type your message here...') }}" class="{{ $field }} py-2"></textarea>
                            </label>
                            @error('details') <p class="text-body-xs text-price-40">{{ $message }}</p> @enderror

                            <input type="text" wire:model="orderNumber" placeholder="{{ __('Order number (optional)') }}" aria-label="{{ __('Order number (optional)') }}" class="{{ $field }} h-11">

                            <button type="submit" wire:loading.attr="disabled" wire:target="escalate" class="flex h-12 shrink-0 items-center justify-center rounded-full bg-ink text-[13px] font-extrabold text-white disabled:opacity-60 sm:h-[38px] sm:text-[12px]">{{ __('Submit Request') }}</button>
                        </form>
                    </div>
                </div>
            @endif

            @if ($reference)
                <div data-msg data-bot class="flex items-start gap-2 sm:gap-2.5">
                    <img src="{{ $avatar }}" alt="" class="size-7 shrink-0 rounded-full bg-brand-yellow object-cover sm:size-8">
                    <div class="flex-1 rounded-[4px] bg-[#FFE994] p-3 text-[15px] leading-5 text-[#0F1724] sm:p-3.5 sm:text-[14px] sm:leading-[18px]" role="status">
                        <p class="font-extrabold">{{ __('Your request has been sent') }}</p>
                        <p>{{ __('Our team will reply by email. Your reference is :reference.', ['reference' => $reference]) }}</p>
                    </div>
                </div>
            @endif

            @if ($messages && ! $handover && ! $offer && ! $pendingOrder)
                <button type="button" @click="open = false" class="h-11 shrink-0 rounded-full border border-[#DEDEDE] bg-surface text-[13px] font-extrabold sm:h-[34px] sm:text-[12px]">{{ __('Continue Shopping') }}</button>
                <button type="button" wire:click="talkToTeam" class="self-center px-3 py-2 text-[13px] font-bold underline sm:py-0 sm:text-[12px]">{{ __('Talk to a person') }}</button>
            @endif
        </div>

        @if ($cartOpen)
            @php($subtotal = app(\App\Support\Cart::class)->subtotalCents($cartLines))
            <div class="flex max-h-[45%] shrink-0 flex-col rounded-2xl sm:rounded-3xl border border-[#DEDEDE] bg-surface" aria-label="{{ __('Your basket') }}">
                <div class="flex items-center justify-between border-b border-[#EDEDED] px-4 py-3">
                    <p class="text-[15px] font-extrabold">{{ __('Your basket') }} <span class="text-[12px] font-bold text-body-muted">({{ $cartLines->sum('quantity') }})</span></p>
                    <button type="button" wire:click="toggleCart" class="flex size-7 items-center justify-center rounded-full border border-[#DEDEDE]" aria-label="{{ __('Close basket') }}"><x-store.icon name="close" class="size-3.5" /></button>
                </div>
                @if ($cartLines->isEmpty())
                    <p class="px-4 py-6 text-center text-[13px] text-body-muted">{{ __('Your basket is empty. Ask me for something to cook!') }}</p>
                @else
                    <ul class="min-h-0 flex-1 divide-y divide-[#EDEDED] overflow-y-auto px-4">
                        @foreach ($cartLines as $line)
                            <li wire:key="asha-cart-{{ $line->variation->id }}" class="flex items-center gap-3 py-2.5">
                                <img src="{{ asset($line->variation->product->image) }}" alt="" class="size-11 shrink-0 rounded-sm border border-[#EDEDED] object-cover">
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-2 text-[12px] leading-4 font-extrabold sm:truncate">{{ $line->variation->product->localized_name }}</p>
                                    <p class="truncate text-[11px] text-body-muted">{{ $line->variation->name }}</p>
                                    @if (! $line->available)
                                        <p class="text-[11px] font-bold text-price-40">{{ __('Out of stock') }}</p>
                                    @else
                                        <p class="text-[13px] font-extrabold text-price-40">{{ money($line->variation->price_cents * $line->quantity) }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-col items-center gap-0.5 sm:flex-row sm:gap-3">
                                <div class="flex items-center rounded-full border border-[#DEDEDE]">
                                    <button type="button" wire:click="changeQuantity({{ $line->variation->id }}, -1)" class="flex size-9 items-center justify-center sm:size-7" aria-label="{{ __('One less') }}"><x-store.icon name="minus" class="size-3" /></button>
                                    <span class="w-5 text-center text-[12px] font-bold">{{ $line->quantity }}</span>
                                    <button type="button" wire:click="changeQuantity({{ $line->variation->id }}, 1)" class="flex size-9 items-center justify-center sm:size-7" aria-label="{{ __('One more') }}"><x-store.icon name="plus" class="size-3" /></button>
                                </div>
                                <button type="button" wire:click="removeItem({{ $line->variation->id }})" class="px-1 py-1.5 text-[12px] font-bold underline sm:py-2 sm:text-[11px]">{{ __('Remove') }}</button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex flex-col gap-2 border-t border-[#EDEDED] px-4 py-3">
                        <p class="flex justify-between text-[15px] font-extrabold"><span>{{ __('Subtotal') }}</span><span>{{ money($subtotal) }}</span></p>
                        @if ($budget)
                            <p @class(['text-[12px] font-bold', 'text-[#007D49]' => ! $budget->over, 'text-price-40' => $budget->over])>
                                {{ $budget->over ? __(':amount over your :budget budget', ['amount' => money($budget->over), 'budget' => money($budget->budget)]) : __(':amount left of your :budget budget', ['amount' => money($budget->left), 'budget' => money($budget->budget)]) }}
                            </p>
                        @endif
                        <div class="flex gap-2">
                            <a href="{{ route('cart') }}" class="flex h-11 flex-1 items-center justify-center rounded-full border border-ink text-[13px] font-extrabold sm:h-[38px] sm:text-[12px]">{{ __('View cart') }}</a>
                            <a href="{{ route('checkout') }}" class="flex h-11 flex-1 items-center justify-center rounded-full bg-ink text-[13px] font-extrabold text-white sm:h-[38px] sm:text-[12px]">{{ __('Checkout') }}</a>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <div>
            <form wire:submit="send" class="flex items-center gap-2">
                <button type="button" x-data="{ count: {{ $cartCount }} }" @cart-updated.window="count = $event.detail.count" wire:click="toggleCart" aria-expanded="{{ $cartOpen ? 'true' : 'false' }}"
                        @class(['relative flex size-12 shrink-0 items-center justify-center rounded-full sm:size-14', 'bg-ink text-white' => $cartOpen, 'bg-brand-yellow' => ! $cartOpen]) aria-label="{{ __('Your basket') }}">
                    <x-store.icon name="shopping-bag" class="size-5" />
                    <span x-show="count > 0" x-cloak x-text="count" class="absolute -top-1 -right-1 flex size-6 items-center justify-center rounded-full bg-ink text-[13px] text-white"></span>
                </button>
                <div class="flex h-12 min-w-0 flex-1 items-center gap-2 rounded-3xl sm:h-14 border border-[#DEDEDE] bg-surface pr-2 pl-4 focus-within:border-ink">
                    <input type="text" wire:model="question" maxlength="500" placeholder="{{ __('Ask Asha anything...') }}" aria-label="{{ __('Ask Asha anything...') }}" enterkeyhint="send" autocomplete="off" class="min-w-0 flex-1 bg-transparent text-[16px] focus:outline-none">
                    <button type="submit" wire:loading.attr="disabled" wire:target="send" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-white disabled:opacity-50" aria-label="{{ __('Send') }}">
                        <svg viewBox="0 0 24 24" fill="currentColor" class="size-5" aria-hidden="true"><path d="M21 3 3 10.5l6.5 2.5L12 20l9-17Z" /></svg>
                    </button>
                </div>
            </form>
            @error('question') <p class="mt-1 text-body-xs text-price-40">{{ $message }}</p> @enderror
            <p class="mt-2 hidden text-center text-[11px] leading-[14px] text-body-muted sm:block">{{ __('Asha is an AI and can make mistakes. Check allergy information on the packaging and confirm important details with the store.') }}</p>
        </div>
    </section>
</div>
