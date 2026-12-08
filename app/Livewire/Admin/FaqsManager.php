<?php

namespace App\Livewire\Admin;

use App\Models\Faq;
use Livewire\Component;

/** Add, edit, reorder, show or hide and delete the questions on the storefront FAQs page. */
class FaqsManager extends Component
{
    public bool $showEditor = false;

    public ?int $editingId = null;

    public string $question = '';

    public string $answer = '';

    public string $questionFr = '';

    public string $answerFr = '';

    public bool $isListed = true;

    public ?int $deletingId = null;

    public function create(): void
    {
        $this->resetEditor();
        $this->showEditor = true;
    }

    public function edit(int $id): void
    {
        $faq = Faq::findOrFail($id);
        $this->resetEditor();
        $this->editingId = $faq->id;
        $this->question = $faq->question;
        $this->answer = $faq->answer;
        $this->questionFr = (string) $faq->question_fr;
        $this->answerFr = (string) $faq->answer_fr;
        $this->isListed = $faq->is_listed;
        $this->showEditor = true;
    }

    public function save(): void
    {
        $this->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'questionFr' => ['nullable', 'string', 'max:255'],
            'answerFr' => ['nullable', 'string', 'max:3000'],
        ], [], ['questionFr' => 'French question', 'answerFr' => 'French answer']);

        $data = [
            'question' => trim($this->question),
            'answer' => trim($this->answer),
            'question_fr' => trim($this->questionFr) ?: null,
            'answer_fr' => trim($this->answerFr) ?: null,
            'is_listed' => $this->isListed,
        ];

        if ($this->editingId) {
            Faq::findOrFail($this->editingId)->update($data);
        } else {
            Faq::create($data + ['sort_order' => (int) Faq::max('sort_order') + 1]);
        }

        session()->flash('success', $this->editingId ? 'FAQ updated.' : 'FAQ added.');
        $this->resetEditor();
    }

    public function toggle(int $id): void
    {
        $faq = Faq::findOrFail($id);
        $faq->update(['is_listed' => ! $faq->is_listed]);
    }

    /** Swap a question with its neighbour above (-1) or below (1). */
    public function move(int $id, int $direction): void
    {
        $faqs = Faq::orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $faqs->search(fn ($f) => $f->id === $id);
        $other = $index === false ? null : $faqs->get($index + ($direction < 0 ? -1 : 1));

        if (! $other) {
            return;
        }

        $faqs->each(fn ($f, $i) => $f->sort_order = $i + 1);
        [$a, $b] = [$faqs[$index], $other];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $faqs->each->save();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        Faq::whereKey($this->deletingId)->delete();
        $this->deletingId = null;
        session()->flash('success', 'FAQ deleted.');
    }

    public function resetEditor(): void
    {
        $this->reset(['showEditor', 'editingId', 'question', 'answer', 'questionFr', 'answerFr', 'isListed']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.faqs-manager', [
            'faqs' => Faq::orderBy('sort_order')->orderBy('id')->get(),
        ])->layout('layouts.admin', ['header' => 'FAQs']);
    }
}
