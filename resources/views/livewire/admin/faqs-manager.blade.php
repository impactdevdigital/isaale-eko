@php($input = 'w-full px-3 py-2.5 rounded-xl border border-[#EEEEEE] bg-white text-sm text-[#111111] focus:outline-none focus:ring-2 focus:ring-[#DF2600]/20 focus:border-[#DF2600]')
@php($label = 'block text-xs font-bold text-[#111111] mb-1.5')
@php($error = 'mt-1 text-[11px] font-bold text-[#DF2600]')

<div class="space-y-6 sm:space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#111111] tracking-tight">FAQs</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#686868] max-w-2xl">
                The questions and answers on the storefront FAQs page. Edit the wording, change the order, hide a question or add a new one. Changes show on the store straight away.
            </p>
        </div>
        <button type="button" wire:click="create" style="background-color: #DF2600;" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-white text-sm font-bold hover:opacity-90">
            + New FAQ
        </button>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-xl bg-[#E9F8F0] border border-[#A6E3C3] text-xs sm:text-sm font-bold text-[#007D49]" role="status">{{ session('success') }}</div>
    @endif

    <section class="bg-white rounded-2xl border border-[#EEEEEE]">
        <div class="p-4 sm:p-6 border-b border-[#EEEEEE]">
            <p class="text-[11px] text-[#686868]">{{ $faqs->where('is_listed', true)->count() }} of {{ $faqs->count() }} showing on the store</p>
        </div>

        <ul class="divide-y divide-[#EEEEEE]">
            @forelse ($faqs as $faq)
                <li wire:key="faq-{{ $faq->id }}" class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 sm:px-6">
                    <div class="flex sm:flex-col gap-1">
                        <button type="button" wire:click="move({{ $faq->id }}, -1)" @disabled($loop->first) aria-label="Move up" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↑</button>
                        <button type="button" wire:click="move({{ $faq->id }}, 1)" @disabled($loop->last) aria-label="Move down" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↓</button>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-extrabold text-[#111111]">{{ $faq->question }}</p>
                        <p class="mt-1 text-[11px] text-[#686868] line-clamp-2">{{ $faq->answer }}</p>
                        @if (! $faq->question_fr || ! $faq->answer_fr)
                            <p class="mt-1 text-[11px] font-bold text-[#B45309]">No French version yet (English shows to French shoppers)</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="px-2 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $faq->is_listed ? 'bg-[#DAF4E7] text-[#007D49]' : 'bg-[#F6F6F6] text-[#686868]' }}">{{ $faq->is_listed ? 'Showing' : 'Hidden' }}</span>
                        <button type="button" wire:click="edit({{ $faq->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">Edit</button>
                        <button type="button" wire:click="toggle({{ $faq->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">{{ $faq->is_listed ? 'Hide' : 'Show' }}</button>
                        <button type="button" wire:click="confirmDelete({{ $faq->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#DF2600] hover:bg-[#FFF0EC]">Delete</button>
                    </div>
                </li>
            @empty
                <li class="p-6 text-sm text-[#686868]">No FAQs yet.</li>
            @endforelse
        </ul>
    </section>

    @if ($showEditor)
        <div class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="faq-editor-title">
            <div class="absolute inset-0 bg-black/50" wire:click="resetEditor"></div>
            <form wire:submit="save" class="relative w-full max-w-xl bg-white rounded-2xl p-6 shadow-2xl space-y-4">
                <h3 id="faq-editor-title" class="text-lg font-black text-[#111111]">{{ $editingId ? 'Edit FAQ' : 'New FAQ' }}</h3>
                <div>
                    <label for="faq-question" class="{{ $label }}">Question</label>
                    <input id="faq-question" type="text" wire:model="question" maxlength="255" class="{{ $input }}">
                    @error('question')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="faq-answer" class="{{ $label }}">Answer</label>
                    <textarea id="faq-answer" wire:model="answer" rows="5" maxlength="3000" class="{{ $input }}"></textarea>
                    @error('answer')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    <p class="mt-1 text-[11px] text-[#686868]">
                        Optional live figures that stay in step with Store Settings: {{ implode(' ', \App\Models\Faq::TOKENS) }}
                    </p>
                </div>
                <div>
                    <label for="faq-question-fr" class="{{ $label }}">Question in French (optional)</label>
                    <input id="faq-question-fr" type="text" wire:model="questionFr" maxlength="255" class="{{ $input }}">
                    @error('questionFr')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="faq-answer-fr" class="{{ $label }}">Answer in French (optional)</label>
                    <textarea id="faq-answer-fr" wire:model="answerFr" rows="4" maxlength="3000" class="{{ $input }}"></textarea>
                    @error('answerFr')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-[#111111]">
                    <input type="checkbox" wire:model="isListed" class="rounded border-[#EEEEEE] text-[#DF2600]"> Show on the store
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="resetEditor" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Save</button>
                </div>
            </form>
        </div>
    @endif

    @if ($deletingId)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="faq-delete-title">
            <div class="absolute inset-0 bg-black/50" wire:click="$set('deletingId', null)"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl">
                <h3 id="faq-delete-title" class="text-lg font-black text-[#111111]">Delete this FAQ?</h3>
                <p class="mt-2 text-sm text-[#686868]">This cannot be undone. To take it off the store for now, use Hide instead.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('deletingId', null)" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Keep it</button>
                    <button type="button" wire:click="delete" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
