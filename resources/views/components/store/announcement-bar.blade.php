@php
    // Messages are managed in Admin > Homepage Banners > Announcement ticker.
    $messages = \Illuminate\Support\Facades\Schema::hasTable('announcements')
        ? \App\Models\Announcement::live()->get()->map(fn ($m) => ['text' => $m->localizedMessage(), 'url' => $m->url()])->values()
        : collect();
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
