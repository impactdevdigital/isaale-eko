@php($input = 'w-full px-3 py-2.5 rounded-xl border border-[#EEEEEE] bg-white text-sm text-[#111111] focus:outline-none focus:ring-2 focus:ring-[#DF2600]/20 focus:border-[#DF2600]')
@php($label = 'block text-xs font-bold text-[#111111] mb-1.5')
@php($error = 'mt-1 text-[11px] font-bold text-[#DF2600]')

<div class="space-y-6 sm:space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#111111] tracking-tight">Customer Reviews</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#686868] max-w-2xl">
                The quotes in the "Why customers return" slideshow on the homepage and stories pages. They rotate in this order. Changes show on the store straight away.
            </p>
        </div>
        <button type="button" wire:click="create" style="background-color: #DF2600;" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-white text-sm font-bold hover:opacity-90">
            + New Review
        </button>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-xl bg-[#E9F8F0] border border-[#A6E3C3] text-xs sm:text-sm font-bold text-[#007D49]" role="status">{{ session('success') }}</div>
    @endif

    <section class="bg-white rounded-2xl border border-[#EEEEEE]">
        <div class="p-4 sm:p-6 border-b border-[#EEEEEE]">
            <p class="text-[11px] text-[#686868]">{{ $reviews->where('is_active', true)->count() }} showing on the store</p>
        </div>

        <ul class="divide-y divide-[#EEEEEE]">
            @forelse ($reviews as $review)
                <li wire:key="review-{{ $review->id }}" class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 sm:px-6">
                    <div class="flex sm:flex-col gap-1">
                        <button type="button" wire:click="move({{ $review->id }}, -1)" @disabled($loop->first) class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30" aria-label="Move up">↑</button>
                        <button type="button" wire:click="move({{ $review->id }}, 1)" @disabled($loop->last) class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30" aria-label="Move down">↓</button>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-[#111111]">“{{ $review->quote }}”</p>
                        <p class="mt-1 text-[11px] font-black uppercase tracking-wider text-[#686868]">
                            - {{ $review->author }}
                            @if ($review->quote_fr)<span class="ml-2 normal-case font-bold tracking-normal">· French added</span>@endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="px-2 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $review->is_active ? 'bg-[#DAF4E7] text-[#007D49]' : 'bg-[#F6F6F6] text-[#686868]' }}">{{ $review->is_active ? 'Live' : 'Hidden' }}</span>
                        <button type="button" wire:click="edit({{ $review->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">Edit</button>
                        <button type="button" wire:click="toggle({{ $review->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">{{ $review->is_active ? 'Hide' : 'Show' }}</button>
                        <button type="button" wire:click="confirmDelete({{ $review->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#DF2600] hover:bg-[#FFF0EC]">Delete</button>
                    </div>
                </li>
            @empty
                <li class="p-6 text-sm text-[#686868]">No reviews yet. The slideshow is hidden until you add one.</li>
            @endforelse
        </ul>
    </section>

    @if ($showEditor)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="review-editor-title">
            <div class="absolute inset-0 bg-black/50" wire:click="resetEditor"></div>
            <form wire:submit="save" class="relative w-full max-w-lg bg-white rounded-2xl p-6 shadow-2xl space-y-4">
                <h3 id="review-editor-title" class="text-lg font-black text-[#111111]">{{ $editingId ? 'Edit review' : 'New review' }}</h3>
                <div>
                    <label for="review-quote" class="{{ $label }}">Review</label>
                    <textarea id="review-quote" wire:model="quote" rows="4" maxlength="400" class="{{ $input }}"></textarea>
                    @error('quote')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="review-quote-fr" class="{{ $label }}">Review in French (optional)</label>
                    <textarea id="review-quote-fr" wire:model="quoteFr" rows="3" maxlength="400" class="{{ $input }}"></textarea>
                    <p class="mt-1 text-[11px] text-[#686868]">Shown on the French site. Left empty, the English review is shown.</p>
                    @error('quoteFr')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="review-author" class="{{ $label }}">Customer name</label>
                    <input id="review-author" type="text" wire:model="author" maxlength="80" class="{{ $input }}">
                    @error('author')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-[#111111]">
                    <input type="checkbox" wire:model="isActive" class="rounded border-[#EEEEEE] text-[#DF2600]"> Show on the store
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetEditor" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Cancel</button>
                    <button type="submit" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Save</button>
                </div>
            </form>
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="review-delete-title">
            <div class="absolute inset-0 bg-black/50" wire:click="$set('deletingId', null)"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl">
                <h3 id="review-delete-title" class="text-lg font-black text-[#111111]">Delete this review?</h3>
                <p class="mt-2 text-sm text-[#686868]">It disappears from the store straight away and can't be brought back. To take it down for now, use Hide instead.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('deletingId', null)" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Keep it</button>
                    <button type="button" wire:click="delete" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
