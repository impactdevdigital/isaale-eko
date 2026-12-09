@php
    $input = 'w-full px-3 py-2.5 rounded-xl border border-[#EEEEEE] bg-white text-sm text-[#111111] focus:outline-none focus:ring-2 focus:ring-[#DF2600]/20 focus:border-[#DF2600]';
    $label = 'block text-xs font-bold text-[#111111] mb-1.5';
    $error = 'mt-1 text-[11px] font-bold text-[#DF2600]';
    $stateStyles = ['Live' => 'bg-[#DAF4E7] text-[#007D49]', 'Scheduled' => 'bg-[#EBF4FF] text-[#0055D4]', 'Ended' => 'bg-[#F6F6F6] text-[#686868]', 'Hidden' => 'bg-[#F6F6F6] text-[#686868]'];
@endphp

<section class="bg-white rounded-2xl border border-[#EEEEEE]" aria-labelledby="announcements-title">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 sm:p-6 border-b border-[#EEEEEE]">
        <div>
            <h3 id="announcements-title" class="text-sm font-extrabold text-[#111111]">Announcement ticker</h3>
            <p class="text-[11px] text-[#686868] max-w-xl">
                The scrolling message bar above the menu on every page. {{ $announcements->filter->isLive()->count() }} showing now. Messages scroll in this order, so put the most important one first (for example loyalty rewards).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="toggleTicker" class="px-3 py-2 rounded-xl border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">
                Whole ticker: {{ $tickerOn ? 'On (click to turn off)' : 'Off (click to turn on)' }}
            </button>
            <button type="button" wire:click="create" style="background-color: #DF2600;" class="px-4 py-2 rounded-xl text-white text-xs font-extrabold hover:opacity-90">+ New announcement</button>
        </div>
    </div>

    @if (session('announcement_success'))
        <div class="m-4 sm:mx-6 p-3 rounded-xl bg-[#E9F8F0] border border-[#A6E3C3] text-xs font-bold text-[#007D49]" role="status">{{ session('announcement_success') }}</div>
    @endif
    @unless ($tickerOn)
        <div class="m-4 sm:mx-6 p-3 rounded-xl bg-[#FFF7E0] border border-[#F3DDA0] text-xs font-bold text-[#8A5A00]">The ticker is switched off, so no announcements show on the store.</div>
    @endunless

    <ul class="divide-y divide-[#EEEEEE]">
        @forelse ($announcements as $a)
            <li wire:key="announcement-{{ $a->id }}" class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 sm:px-6">
                <div class="flex sm:flex-col gap-1">
                    <button type="button" wire:click="move({{ $a->id }}, -1)" @disabled($loop->first) aria-label="Move up" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↑</button>
                    <button type="button" wire:click="move({{ $a->id }}, 1)" @disabled($loop->last) aria-label="Move down" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↓</button>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-extrabold text-[#111111]">{{ $a->message }}</p>
                    <p class="mt-1 text-[11px] text-[#686868]">
                        {{ $a->link ? 'Links to '.$a->link : 'No link' }}
                        @if ($a->starts_at) · starts {{ $a->starts_at->timezone(config('shop.timezone', 'America/Moncton'))->format('M j, g:i A') }} @endif
                        @if ($a->ends_at) · ends {{ $a->ends_at->timezone(config('shop.timezone', 'America/Moncton'))->format('M j, g:i A') }} @endif
                        @if (! $a->message_fr) · <span class="font-bold text-[#B45309]">no French version</span> @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="px-2 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $stateStyles[$a->state()] }}">{{ $a->state() }}</span>
                    <button type="button" wire:click="edit({{ $a->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">Edit</button>
                    <button type="button" wire:click="toggle({{ $a->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">{{ $a->is_active ? 'Deactivate' : 'Activate' }}</button>
                    <button type="button" wire:click="confirmDelete({{ $a->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#DF2600] hover:bg-[#FFF0EC]">Delete</button>
                </div>
            </li>
        @empty
            <li class="p-6 text-sm text-[#686868]">No announcements yet. The ticker stays hidden until one is live.</li>
        @endforelse
    </ul>

    @if ($showEditor)
        <div class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="announcement-editor-title">
            <div class="absolute inset-0 bg-black/50" wire:click="resetEditor"></div>
            <form wire:submit="save" class="relative w-full max-w-lg bg-white rounded-2xl p-6 shadow-2xl space-y-4">
                <h3 id="announcement-editor-title" class="text-lg font-black text-[#111111]">{{ $editingId ? 'Edit announcement' : 'New announcement' }}</h3>
                <div>
                    <label for="ann-message" class="{{ $label }}">Message</label>
                    <input id="ann-message" type="text" wire:model="message" maxlength="160" class="{{ $input }}">
                    @error('message')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ann-message-fr" class="{{ $label }}">Message in French (optional)</label>
                    <input id="ann-message-fr" type="text" wire:model="messageFr" maxlength="160" class="{{ $input }}">
                    @error('messageFr')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ann-link" class="{{ $label }}">Link when clicked (optional)</label>
                    <input id="ann-link" type="text" wire:model="link" maxlength="200" placeholder="/shop or /account/rewards" class="{{ $input }}">
                    @error('link')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="ann-start" class="{{ $label }}">Start showing (optional)</label>
                        <input id="ann-start" type="datetime-local" wire:model="startsAt" class="{{ $input }}">
                        @error('startsAt')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="ann-end" class="{{ $label }}">Stop showing (optional)</label>
                        <input id="ann-end" type="datetime-local" wire:model="endsAt" class="{{ $input }}">
                        @error('endsAt')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-[#111111]">
                    <input type="checkbox" wire:model="isActive" class="rounded border-[#EEEEEE] text-[#DF2600]"> Active
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetEditor" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Save</button>
                </div>
            </form>
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="announcement-delete-title">
            <div class="absolute inset-0 bg-black/50" wire:click="$set('deletingId', null)"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl">
                <h3 id="announcement-delete-title" class="text-lg font-black text-[#111111]">Delete this announcement?</h3>
                <p class="mt-2 text-sm text-[#686868]">This cannot be undone. To pause it instead, use Deactivate.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('deletingId', null)" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Keep it</button>
                    <button type="button" wire:click="delete" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Delete</button>
                </div>
            </div>
        </div>
    @endif
</section>
