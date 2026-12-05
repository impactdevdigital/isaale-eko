<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use Livewire\Component;

/**
 * Customer reviews in the homepage "Why customers return" slideshow:
 * add, edit, reorder, hide and delete.
 */
class ReviewsManager extends Component
{
    public bool $showEditor = false;

    public ?int $editingId = null;

    public string $quote = '';

    public string $quoteFr = '';

    public string $author = '';

    public bool $isActive = true;

    public ?int $deletingId = null;

    public function create(): void
    {
        $this->resetEditor();
        $this->showEditor = true;
    }

    public function edit(int $id): void
    {
        $review = Review::findOrFail($id);
        $this->resetEditor();
        $this->editingId = $review->id;
        $this->quote = $review->quote;
        $this->quoteFr = (string) $review->quote_fr;
        $this->author = $review->author;
        $this->isActive = $review->is_active;
        $this->showEditor = true;
    }

    public function save(): void
    {
        $this->validate([
            'quote' => ['required', 'string', 'max:400'],
            'quoteFr' => ['nullable', 'string', 'max:400'],
            'author' => ['required', 'string', 'max:80'],
        ], [], ['quote' => 'review', 'quoteFr' => 'French review', 'author' => 'name']);

        $data = [
            'quote' => trim($this->quote),
            'quote_fr' => trim($this->quoteFr) ?: null,
            'author' => trim($this->author),
            'is_active' => $this->isActive,
        ];

        if ($this->editingId) {
            Review::findOrFail($this->editingId)->update($data);
        } else {
            Review::create($data + ['sort_order' => (int) Review::max('sort_order') + 1]);
        }

        session()->flash('success', $this->editingId ? 'Review updated.' : 'Review added.');
        $this->resetEditor();
    }

    public function toggle(int $id): void
    {
        $review = Review::findOrFail($id);
        $review->update(['is_active' => ! $review->is_active]);
    }

    /** Swap a review with its neighbour above (-1) or below (1). */
    public function move(int $id, int $direction): void
    {
        $reviews = Review::orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $reviews->search(fn ($r) => $r->id === $id);
        $other = $index === false ? null : $reviews->get($index + ($direction < 0 ? -1 : 1));

        if (! $other) {
            return;
        }

        $reviews->each(fn ($r, $i) => $r->sort_order = $i + 1);
        [$a, $b] = [$reviews[$index], $other];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $reviews->each->save();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        Review::whereKey($this->deletingId)->delete();
        $this->deletingId = null;
        session()->flash('success', 'Review deleted.');
    }

    public function resetEditor(): void
    {
        $this->reset(['showEditor', 'editingId', 'quote', 'quoteFr', 'author', 'isActive']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.reviews-manager', [
            'reviews' => Review::orderBy('sort_order')->orderBy('id')->get(),
        ])->layout('layouts.admin', ['header' => 'Customer Reviews']);
    }
}
