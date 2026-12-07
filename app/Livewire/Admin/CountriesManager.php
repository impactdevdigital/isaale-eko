<?php

namespace App\Livewire\Admin;

use App\Models\Country;
use App\Models\Recipe;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Countries the store shops by: add, edit, reorder, show or hide, delete.
 * A country shows on the home page, shop filter and its own page only while it is listed;
 * the home page tile also needs a picture.
 */
class CountriesManager extends Component
{
    use WithFileUploads;

    public bool $showEditor = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $nameFr = '';

    public string $demonym = '';

    public string $code = '';

    public string $tagline = '';

    public string $theme = 'green';

    public string $bannerDescription = '';

    public bool $isListed = true;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $tileImage = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $bannerImage = null;

    public ?string $currentTile = null;

    public ?string $currentBanner = null;

    public ?int $deletingId = null;

    public function create(): void
    {
        $this->resetEditor();
        $this->showEditor = true;
    }

    public function edit(int $id): void
    {
        $country = Country::findOrFail($id);
        $this->resetEditor();
        $this->editingId = $country->id;
        $this->name = $country->name;
        $this->nameFr = (string) $country->name_fr;
        $this->demonym = (string) $country->demonym;
        $this->code = (string) $country->code;
        $this->tagline = (string) $country->tagline;
        $this->theme = $country->theme ?: 'green';
        $this->bannerDescription = (string) $country->banner_description;
        $this->isListed = $country->is_listed;
        $this->currentTile = $country->image;
        $this->currentBanner = $country->banner_image;
        $this->showEditor = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'nameFr' => ['nullable', 'string', 'max:60'],
            'demonym' => ['nullable', 'string', 'max:40'],
            'code' => ['nullable', 'alpha', 'size:2'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'theme' => ['required', 'in:green,yellow'],
            'bannerDescription' => ['nullable', 'string', 'max:300'],
            'tileImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'bannerImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], ['nameFr' => 'French name', 'code' => 'country code', 'tileImage' => 'home tile picture', 'bannerImage' => 'banner picture']);

        $data = [
            'name' => trim($this->name),
            'name_fr' => trim($this->nameFr) ?: null,
            'demonym' => trim($this->demonym) ?: null,
            'code' => strtoupper(trim($this->code)) ?: null,
            'tagline' => trim($this->tagline) ?: null,
            'theme' => $this->theme,
            'banner_description' => trim($this->bannerDescription) ?: null,
            'is_listed' => $this->isListed,
        ];

        if ($this->tileImage) {
            $data['image'] = $this->storeImage($this->tileImage, $data['name'], 'tile');
        }

        if ($this->bannerImage) {
            $data['banner_image'] = $this->storeImage($this->bannerImage, $data['name'], 'banner');
        }

        if ($this->editingId) {
            Country::findOrFail($this->editingId)->update($data);
        } else {
            Country::create($data + [
                'slug' => $this->uniqueSlug($data['name']),
                'sort_order' => (int) Country::max('sort_order') + 1,
            ]);
        }

        session()->flash('success', $this->editingId ? 'Country updated.' : 'Country added.');
        $this->resetEditor();
    }

    public function removeImage(string $which): void
    {
        if (! $this->editingId || ! in_array($which, ['image', 'banner_image'], true)) {
            return;
        }

        Country::findOrFail($this->editingId)->update([$which => null]);
        $this->currentTile = $which === 'image' ? null : $this->currentTile;
        $this->currentBanner = $which === 'banner_image' ? null : $this->currentBanner;
    }

    public function toggle(int $id): void
    {
        $country = Country::findOrFail($id);
        $country->update(['is_listed' => ! $country->is_listed]);
    }

    /** Swap a country with its neighbour above (-1) or below (1). */
    public function move(int $id, int $direction): void
    {
        $countries = Country::orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $countries->search(fn ($c) => $c->id === $id);
        $other = $index === false ? null : $countries->get($index + ($direction < 0 ? -1 : 1));

        if (! $other) {
            return;
        }

        $countries->each(fn ($c, $i) => $c->sort_order = $i + 1);
        [$a, $b] = [$countries[$index], $other];
        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $countries->each->save();
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
    }

    public function delete(): void
    {
        $country = Country::find($this->deletingId);
        $this->deletingId = null;

        if (! $country) {
            return;
        }

        if ($country->products()->exists() || Recipe::where('country_id', $country->id)->exists()) {
            session()->flash('error', "{$country->name} still has products or recipes. Hide it instead, or move them to another country first.");

            return;
        }

        $country->delete();
        session()->flash('success', 'Country deleted.');
    }

    public function resetEditor(): void
    {
        $this->reset(['showEditor', 'editingId', 'name', 'nameFr', 'demonym', 'code', 'tagline', 'theme', 'bannerDescription', 'isListed', 'tileImage', 'bannerImage', 'currentTile', 'currentBanner']);
        $this->resetValidation();
    }

    private function storeImage($file, string $name, string $kind): string
    {
        $path = $file->storeAs('countries', Str::slug($name).'-'.$kind.'-'.Str::lower(Str::random(6)).'.'.$file->extension(), 'public');

        return 'storage/'.$path;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'country';
        $slug = $base;

        for ($i = 2; Country::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function render()
    {
        $recipeCounts = Recipe::selectRaw('country_id, count(*) as total')->whereNotNull('country_id')->groupBy('country_id')->pluck('total', 'country_id');

        return view('livewire.admin.countries-manager', [
            'countries' => Country::withCount('products')->orderBy('sort_order')->orderBy('id')->get(),
            'recipeCounts' => $recipeCounts,
        ])->layout('layouts.admin', ['header' => 'Countries']);
    }
}
