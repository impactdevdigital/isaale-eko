<?php

namespace App\Livewire\Admin;

use App\Models\Announcement;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Livewire\Component;

/** The announcement ticker section of the Homepage Banners page. */
class AnnouncementsPanel extends Component
{
    public bool $showEditor = false;

    public ?int $editingId = null;

    public string $message = '';

    public string $messageFr = '';

    public string $link = '';

    public bool $isActive = true;

    public string $startsAt = '';

    public string $endsAt = '';

    public ?int $deletingId = null;

    public function create(): void
    {
        $this->resetEditor();
        $this->showEditor = true;
    }

    public function edit(int $id): void
    {
        $a = Announcement::findOrFail($id);
        $this->resetEditor();
        $this->editingId = $a->id;
        $this->message = $a->message;
        $this->messageFr = (string) $a->message_fr;
        $this->link = (string) $a->link;
        $this->isActive = $a->is_active;
        $this->startsAt = $a->starts_at?->timezone($this->tz())->format('Y-m-d\TH:i') ?? '';
        $this->endsAt = $a->ends_at?->timezone($this->tz())->format('Y-m-d\TH:i') ?? '';
        $this->showEditor = true;
    }

    public function save(): void
    {
        $this->validate([
            'message' => ['required', 'string', 'max:160'],
            'messageFr' => ['nullable', 'string', 'max:160'],
            'link' => ['nullable', 'string', 'max:200', 'regex:/^(\/|https?:\/\/)/'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after:startsAt'],
        ], [
            'link.regex' => 'The link must start with / (a page on this site, like /shop) or https://.',
            'endsAt.after' => 'The end must be after the start.',
        ], ['messageFr' => 'French message', 'startsAt' => 'start', 'endsAt' => 'end']);

        $data = [
            'message' => trim($this->message),
            'message_fr' => trim($this->messageFr) ?: null,
            'link' => trim($this->link) ?: null,
            'is_active' => $this->isActive,
            'starts_at' => $this->startsAt ? CarbonImmutable::parse($this->startsAt, $this->tz())->utc() : null,
            'ends_at' => $this->endsAt ? CarbonImmutable::parse($this->endsAt, $this->tz())->utc() : null,
        ];

        if ($this->editingId) {
            Announcement::findOrFail($this->editingId)->update($data);
        } else {
            Announcement::create($data + ['sort_order' => (int) Announcement::max('sort_order') + 1]);
        }

        session()->flash('announcement_success', $this->editingId ? 'Announcement updated.' : 'Announcement added.');
        $this->resetEditor();
    }

    public function toggle(int $id): void
    {
        $a = Announcement::findOrFail($id);
        $a->update(['is_active' => ! $a->is_active]);
    }

    /** The whole ticker on or off (the same switch as in Store Controls). */
    public function toggleTicker(): void
    {
        Setting::put('marquee_enabled', $this->tickerOn() ? 'no' : 'yes', auth()->id());
    }

    public function move(int $id, int $direction): void
    {
        $all = Announcement::orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $all->search(fn ($a) => $a->id === $id);
        $other = $index === false ? null : $all->get($index + ($direction < 0 ? -1 : 1));

        if (! $other) {
            return;
        }

        $all->each(fn ($a, $i) => $a->sort_order = $i + 1);
        [$a, $b] = [$all[$index], $other];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $all->each->save();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        Announcement::whereKey($this->deletingId)->delete();
        $this->deletingId = null;
        session()->flash('announcement_success', 'Announcement deleted.');
    }

    public function resetEditor(): void
    {
        $this->reset(['showEditor', 'editingId', 'message', 'messageFr', 'link', 'isActive', 'startsAt', 'endsAt']);
        $this->resetValidation();
    }

    private function tickerOn(): bool
    {
        return Setting::get('marquee_enabled', 'yes') === 'yes';
    }

    private function tz(): string
    {
        return config('shop.timezone', 'America/Moncton');
    }

    public function render()
    {
        return view('livewire.admin.announcements-panel', [
            'announcements' => Announcement::orderBy('sort_order')->orderBy('id')->get(),
            'tickerOn' => $this->tickerOn(),
        ]);
    }
}
