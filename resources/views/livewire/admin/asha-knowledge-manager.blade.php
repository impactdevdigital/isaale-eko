@php
    $tz = config('shop.timezone');
    $input = 'w-full px-3 py-2.5 rounded-xl border border-[#EEEEEE] bg-white text-sm focus:outline-none focus:ring-2 focus:ring-[#DF2600]/20 focus:border-[#DF2600]';
@endphp

<div class="space-y-6 sm:space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#111111] tracking-tight">Asha Knowledge</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#686868] max-w-2xl">
                Answers Asha can give that aren't on the website, such as delivery days for fresh fish or holiday hours.
                Write each question once: Asha matches what shoppers ask by meaning, not exact words.
            </p>
        </div>
        <button type="button" wire:click="create" class="px-4 py-2.5 rounded-xl bg-[#111111] text-sm font-bold text-white hover:bg-[#333333]">Add an answer</button>
    </div>

    @if (session('saved'))
        <p class="p-3 rounded-xl bg-[#E9F8F0] text-sm font-bold text-[#007D49]" role="status">{{ session('saved') }}</p>
    @endif

    @if ($formOpen)
        <form wire:submit="save" class="bg-white rounded-2xl border border-[#EEEEEE] p-4 sm:p-6 space-y-4">
            <h3 class="text-sm font-extrabold text-[#111111]">{{ $editing ? 'Edit answer' : 'New answer' }}</h3>
            <label class="block space-y-1.5">
                <span class="text-xs font-bold text-[#111111]">Question</span>
                <input type="text" wire:model="question" maxlength="255" placeholder="e.g. When does fresh fish arrive?" class="{{ $input }}">
                @error('question') <span class="text-xs text-[#DF2600]">{{ $message }}</span> @enderror
            </label>
            <label class="block space-y-1.5">
                <span class="text-xs font-bold text-[#111111]">Answer</span>
                <textarea wire:model="answer" rows="3" maxlength="2000" class="{{ $input }}"></textarea>
                @error('answer') <span class="text-xs text-[#DF2600]">{{ $message }}</span> @enderror
            </label>
            <label class="block space-y-1.5">
                <span class="text-xs font-bold text-[#111111]">French answer (optional)</span>
                <textarea wire:model="answerFr" rows="2" maxlength="2000" class="{{ $input }}"></textarea>
                <span class="block text-[11px] text-[#686868]">Without it, Asha translates the English answer for French shoppers.</span>
            </label>
            <div class="flex flex-col sm:flex-row gap-4">
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" wire:model="isActive" class="rounded"> Asha uses this answer</label>
                <label class="flex items-center gap-2 text-sm">
                    <span class="font-bold">Stop using it after</span>
                    <input type="date" wire:model="expiresAt" class="px-3 py-2 rounded-xl border border-[#EEEEEE]">
                </label>
            </div>
            @error('expiresAt') <span class="text-xs text-[#DF2600]">{{ $message }}</span> @enderror
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#DF2600] text-sm font-bold text-white">Save</button>
                <button type="button" wire:click="cancel" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold">Cancel</button>
            </div>
        </form>
    @endif

    <section class="bg-white rounded-2xl border border-[#EEEEEE] p-4 sm:p-6">
        <h3 class="text-sm font-extrabold text-[#111111]">Questions Asha couldn't answer</h3>
        <p class="mt-1 text-xs text-[#686868]">Including recipes she doesn't have yet. Email addresses and phone numbers are removed.</p>
        @if ($unanswered->isEmpty())
            <p class="mt-3 text-sm text-[#686868]">Nothing waiting.</p>
        @else
            <ul class="mt-3 divide-y divide-[#EEEEEE]">
                @foreach ($unanswered as $open)
                    <li wire:key="open-{{ $open->id }}" class="flex flex-col sm:flex-row sm:items-center gap-2 py-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-[#111111]">{{ $open->question }}</p>
                            <p class="text-[11px] text-[#686868]">
                                {{ $open->reason === 'no_recipe' ? 'Recipe not available' : 'No answer' }}
                                · asked {{ $open->times_asked }} {{ str('time')->plural($open->times_asked) }}
                                · last {{ $open->last_asked_at->timezone($tz)->format('j M, g:ia') }}
                            </p>
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" wire:click="answerQuestion({{ $open->id }})" class="px-3 py-2 rounded-xl bg-[#111111] text-xs font-bold text-white">Write an answer</button>
                            <button type="button" wire:click="dismiss({{ $open->id }})" class="px-3 py-2 rounded-xl border border-[#EEEEEE] text-xs font-bold">Dismiss</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="bg-white rounded-2xl border border-[#EEEEEE] p-4 sm:p-6">
        <h3 class="text-sm font-extrabold text-[#111111]">Answers ({{ $entries->count() }})</h3>
        <p class="mt-1 text-xs text-[#686868]">Asha also knows opening hours, address, pickup, payment, contact details, products and approved recipes from the rest of the admin.</p>
        @if ($entries->isEmpty())
            <p class="mt-3 text-sm text-[#686868]">No answers yet.</p>
        @else
            <ul class="mt-3 divide-y divide-[#EEEEEE]">
                @foreach ($entries as $entry)
                    @php($expired = $entry->expires_at && $entry->expires_at->isPast())
                    <li wire:key="entry-{{ $entry->id }}" class="flex flex-col sm:flex-row gap-2 py-3">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-[#111111]">{{ $entry->question }}</p>
                            <p class="text-sm text-[#686868] whitespace-pre-line">{{ $entry->answer }}</p>
                            <p class="mt-1 text-[11px] font-bold {{ $entry->is_active && ! $expired ? 'text-[#007D49]' : 'text-[#A0A0A0]' }}">
                                {{ ! $entry->is_active ? 'Off' : ($expired ? 'Ended' : 'In use') }}
                                @if ($entry->expires_at) · until {{ $entry->expires_at->timezone($tz)->format('j M Y') }} @endif
                                @if ($entry->answer_fr) · French added @endif
                            </p>
                        </div>
                        <div class="flex gap-2 shrink-0 sm:items-start">
                            <button type="button" wire:click="edit({{ $entry->id }})" class="px-3 py-2 rounded-xl border border-[#EEEEEE] text-xs font-bold">Edit</button>
                            <button type="button" wire:click="toggle({{ $entry->id }})" class="px-3 py-2 rounded-xl border border-[#EEEEEE] text-xs font-bold">{{ $entry->is_active ? 'Turn off' : 'Turn on' }}</button>
                            <button type="button" wire:click="delete({{ $entry->id }})" wire:confirm="Delete this answer?" class="px-3 py-2 rounded-xl text-xs font-bold text-[#DF2600] hover:bg-[#FDF0ED]">Delete</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
