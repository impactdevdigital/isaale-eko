@php
    // Messages and links come from Admin > Store Controls > Announcement Bar.
    // The built-in English messages are shown in French when the shopper switches language.
    $messages = collect(range(1, 4))
        ->map(function (int $n) {
            $text = trim((string) \App\Models\Setting::get("marquee_message_{$n}"));
            $link = trim((string) \App\Models\Setting::get("marquee_link_{$n}"));
            if ($text === '') {
                return null;
            }

            return ['text' => __($text), 'url' => $link === '' ? null : (str_starts_with($link, '/') ? url($link) : $link)];
        })
        ->filter()
        ->values();
@endphp

@if (\App\Models\Setting::get('marquee_enabled', 'yes') === 'yes' && $messages->isNotEmpty())
    <div x-data="{
            i: 0,
            n: {{ $messages->count() }},
            timer: null,
            paused: false,
            start() {
                if (this.n < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                this.timer = setInterval(() => { if (! this.paused && ! document.hidden) this.i = (this.i + 1) % this.n; }, 5000);
            },
            stop() { clearInterval(this.timer); },
            destroy() { this.stop(); }
         }"
         x-init="start()"
         @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false"
         role="region" aria-roledescription="carousel" aria-label="{{ __('Announcements') }}"
         class="bg-brand-yellow text-ink">
        <div class="page-container relative flex h-9 items-center justify-center">
            @foreach ($messages as $k => $m)
                <div x-show="i === {{ $k }}" @if (! $loop->first) x-cloak @endif
                     x-transition:enter="transition-opacity duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     class="absolute inset-x-0 flex items-center justify-center px-10 text-center text-[12px] leading-4 font-extrabold md:text-[13px]">
                    @if ($m['url'])
                        <a href="{{ $m['url'] }}" class="line-clamp-2 underline-offset-2 hover:underline md:line-clamp-1">{{ $m['text'] }}</a>
                    @else
                        <span class="line-clamp-2 md:line-clamp-1">{{ $m['text'] }}</span>
                    @endif
                </div>
            @endforeach

            @if ($messages->count() > 1)
                <button type="button" @click="i = (i - 1 + n) % n" class="absolute left-0 flex size-9 items-center justify-center md:left-2" aria-label="{{ __('Previous message') }}">
                    <x-store.icon name="arrow-left" class="size-3.5" />
                </button>
                <button type="button" @click="i = (i + 1) % n" class="absolute right-0 flex size-9 items-center justify-center md:right-2" aria-label="{{ __('Next message') }}">
                    <x-store.icon name="chevron-right" class="size-3.5" />
                </button>
            @endif
        </div>
    </div>
@endif
