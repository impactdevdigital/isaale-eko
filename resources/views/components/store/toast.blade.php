{{-- Pop-up message. Any Livewire component can show one with:
     $this->dispatch('toast', message: '...', type: 'success'|'warning', link: $url, linkLabel: '...') --}}
<div
    x-data="{
        show: false, message: '', type: 'success', link: null, linkLabel: null, timer: null,
        open(d) {
            this.message = d.message || ''; this.type = d.type || 'success';
            this.link = d.link || null; this.linkLabel = d.linkLabel || null;
            this.show = true; clearTimeout(this.timer);
            this.timer = setTimeout(() => this.show = false, 6000);
        },
        destroy() { clearTimeout(this.timer); },
    }"
    @toast.window="open($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-4 z-[70] flex justify-center px-4"
>
    <div x-show="show" x-cloak x-transition.opacity.duration.200ms role="status" aria-live="polite"
         :class="type === 'warning' ? 'border-price-20 bg-sale-10 text-price-50' : 'border-brand-yellow-40 bg-brand-yellow-10 text-ink'"
         class="pointer-events-auto flex max-w-md items-center gap-3 rounded-xl border px-4 py-3 text-body-sm font-medium shadow-[0_8px_24px_rgb(0_0_0/0.18)]">
        <span x-text="message"></span>
        <template x-if="link"><a :href="link" wire:navigate class="shrink-0 font-bold underline" x-text="linkLabel"></a></template>
        <button type="button" @click="show = false" class="shrink-0 text-lg leading-none" aria-label="{{ __('Close') }}">&times;</button>
    </div>
</div>
