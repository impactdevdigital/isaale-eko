<?php

namespace App\Livewire\Admin;

use App\Models\AshaKnowledge;
use App\Models\AshaUnanswered;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Asha Knowledge: answers staff give Asha, and the questions she could not
 * answer. Managers only. Asha matches shoppers' questions to these by
 * meaning, so entries don't need every wording.
 */
class AshaKnowledgeManager extends Component
{
    #[Locked]
    public ?int $editing = null;

    /** The unanswered question being answered, closed when the entry is saved. */
    #[Locked]
    public ?int $answering = null;

    public bool $formOpen = false;

    public string $question = '';

    public string $answer = '';

    public string $answerFr = '';

    public bool $isActive = true;

    public string $expiresAt = '';

    public function create(): void
    {
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $entry = AshaKnowledge::findOrFail($id);
        $this->resetForm();
        $this->editing = $entry->id;
        $this->question = $entry->question;
        $this->answer = $entry->answer;
        $this->answerFr = (string) $entry->answer_fr;
        $this->isActive = $entry->is_active;
        $this->expiresAt = $entry->expires_at?->timezone(config('shop.timezone'))->format('Y-m-d') ?? '';
        $this->formOpen = true;
    }

    public function answerQuestion(int $id): void
    {
        $open = AshaUnanswered::findOrFail($id);
        $this->resetForm();
        $this->answering = $open->id;
        $this->question = $open->question;
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'answerFr' => ['nullable', 'string', 'max:2000'],
            'expiresAt' => ['nullable', 'date', 'after:today'],
        ], [], ['answerFr' => 'French answer', 'expiresAt' => 'end date']);

        $values = [
            'question' => trim($this->question),
            'answer' => trim($this->answer),
            'answer_fr' => trim($this->answerFr) ?: null,
            'is_active' => $this->isActive,
            // Shows until the end of that day, store time.
            'expires_at' => $this->expiresAt ? now(config('shop.timezone'))->parse($this->expiresAt)->endOfDay()->utc() : null,
        ];

        $this->editing ? AshaKnowledge::findOrFail($this->editing)->update($values) : AshaKnowledge::create($values);

        if ($this->answering) {
            AshaUnanswered::whereKey($this->answering)->update(['resolved_at' => now()]);
        }

        $this->resetForm();
        session()->flash('saved', 'Saved. Asha uses it from her next answer.');
    }

    public function toggle(int $id): void
    {
        $entry = AshaKnowledge::findOrFail($id);
        $entry->update(['is_active' => ! $entry->is_active]);
    }

    public function delete(int $id): void
    {
        AshaKnowledge::whereKey($id)->delete();
    }

    public function dismiss(int $id): void
    {
        AshaUnanswered::whereKey($id)->update(['resolved_at' => now()]);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editing', 'answering', 'formOpen', 'question', 'answer', 'answerFr', 'expiresAt');
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.admin.asha-knowledge-manager', [
            'entries' => AshaKnowledge::latest('updated_at')->get(),
            'unanswered' => AshaUnanswered::whereNull('resolved_at')->orderByDesc('times_asked')->latest('last_asked_at')->take(50)->get(),
        ])->layout('layouts.admin', ['header' => 'Asha Knowledge']);
    }
}
