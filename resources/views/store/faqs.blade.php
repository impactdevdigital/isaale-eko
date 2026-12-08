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
            @forelse ($faqs as [$question, $answer])
                <details class="group p-5" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-[16px] font-bold text-ink">
                        {{ $question }}
                        <x-store.icon name="arrow-down" class="size-3 shrink-0 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="mt-3 whitespace-pre-line text-body text-ink/90">{{ $answer }}</p>
                </details>
            @empty
                <p class="p-5 text-body text-ink/90">{{ __("No questions yet. Please use the Help & Contact page.") }}</p>
            @endforelse
        </div>

        <p class="mt-8 max-w-3xl text-body-sm text-body-muted">
            {{ __('Did not find your answer?') }}
            <a href="{{ route('help') }}" class="font-bold text-ink underline">{{ __('Contact us') }}</a>
            · <a href="{{ route('delivery') }}" class="font-bold text-ink underline">{{ __('Delivery & pickup') }}</a>
        </p>
    </div>
</x-layouts::store>
