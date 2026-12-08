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
    @php
        // About 14 seconds per message keeps the speed readable without feeling busy.
        $duration = max(28, $messages->count() * 14);
    @endphp
    {{-- Continuous horizontal ticker. Pure CSS (no timers), pauses on hover/focus, static when reduced motion is on. --}}
    <div class="ticker overflow-hidden bg-brand-yellow text-ink" role="region" aria-label="{{ __('Announcements') }}">
        <div class="ticker-track h-9 items-center" style="--ticker-duration: {{ $duration }}s">
            @foreach ([false, true] as $copy)
                <div class="flex min-w-[100vw] shrink-0 items-center justify-around" @if ($copy) aria-hidden="true" @endif>
                    @foreach ($messages as $m)
                        <span class="flex items-center whitespace-nowrap px-10 text-[12px] leading-4 font-extrabold md:text-[13px]">
                            @if ($m['url'])
                                <a href="{{ $m['url'] }}" @if ($copy) tabindex="-1" @endif class="underline-offset-2 hover:underline">{{ $m['text'] }}</a>
                            @else
                                {{ $m['text'] }}
                            @endif
                            <span class="ml-20 inline-block size-1.5 rounded-full bg-ink/40" aria-hidden="true"></span>
                        </span>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif
