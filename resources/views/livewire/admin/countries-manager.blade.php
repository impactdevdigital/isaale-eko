@php($input = 'w-full px-3 py-2.5 rounded-xl border border-[#EEEEEE] bg-white text-sm text-[#111111] focus:outline-none focus:ring-2 focus:ring-[#DF2600]/20 focus:border-[#DF2600]')
@php($label = 'block text-xs font-bold text-[#111111] mb-1.5')
@php($error = 'mt-1 text-[11px] font-bold text-[#DF2600]')

<div class="space-y-6 sm:space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#111111] tracking-tight">Countries</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#686868] max-w-2xl">
                The countries shoppers can browse by. A listed country appears in the shop filter, on its own page and in the recipe country tabs. It also gets a tile on the home page when it has a tile picture. Assign products to a country in Products & Inventory, and recipes in Kitchen & Recipes.
            </p>
        </div>
        <button type="button" wire:click="create" style="background-color: #DF2600;" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-white text-sm font-bold hover:opacity-90">
            + New Country
        </button>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-xl bg-[#E9F8F0] border border-[#A6E3C3] text-xs sm:text-sm font-bold text-[#007D49]" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-4 rounded-xl bg-[#FFF0EC] border border-[#FFC9BB] text-xs sm:text-sm font-bold text-[#DF2600]" role="alert">{{ session('error') }}</div>
    @endif

    <section class="bg-white rounded-2xl border border-[#EEEEEE]">
        <div class="p-4 sm:p-6 border-b border-[#EEEEEE]">
            <p class="text-[11px] text-[#686868]">{{ $countries->where('is_listed', true)->count() }} of {{ $countries->count() }} showing on the store</p>
        </div>

        <ul class="divide-y divide-[#EEEEEE]">
            @forelse ($countries as $country)
                <li wire:key="country-{{ $country->id }}" class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 sm:px-6">
                    <div class="flex sm:flex-col gap-1">
                        <button type="button" wire:click="move({{ $country->id }}, -1)" @disabled($loop->first) aria-label="Move up" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↑</button>
                        <button type="button" wire:click="move({{ $country->id }}, 1)" @disabled($loop->last) aria-label="Move down" class="size-7 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] disabled:opacity-30">↓</button>
                    </div>
                    <div class="size-14 shrink-0 rounded-xl bg-[#F6F6F6] overflow-hidden flex items-center justify-center">
                        @if ($country->image)
                            <img src="{{ asset($country->image) }}" alt="" class="size-full object-contain">
                        @else
                            <span class="text-[10px] font-bold text-[#686868] text-center leading-tight">No tile picture</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-extrabold text-[#111111]">{{ $country->name }} @if ($country->code)<span class="ml-1 text-[11px] font-bold text-[#686868]">{{ $country->code }}</span>@endif</p>
                        <p class="mt-1 text-[11px] text-[#686868]">
                            {{ $country->products_count }} {{ \Illuminate\Support\Str::plural('product', $country->products_count) }}
                            · {{ $recipeCounts[$country->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('recipe', $recipeCounts[$country->id] ?? 0) }}
                            · /shop/country/{{ $country->slug }}
                            @if ($country->is_listed && ! $country->image)<span class="font-bold text-[#B45309]">· no home tile until a picture is added</span>@endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span class="px-2 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $country->is_listed ? 'bg-[#DAF4E7] text-[#007D49]' : 'bg-[#F6F6F6] text-[#686868]' }}">{{ $country->is_listed ? 'Listed' : 'Hidden' }}</span>
                        <button type="button" wire:click="edit({{ $country->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">Edit</button>
                        <button type="button" wire:click="toggle({{ $country->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#111111] hover:bg-[#F6F6F6]">{{ $country->is_listed ? 'Hide' : 'List' }}</button>
                        <button type="button" wire:click="confirmDelete({{ $country->id }})" class="px-3 py-1.5 rounded-lg border border-[#EEEEEE] text-xs font-bold text-[#DF2600] hover:bg-[#FFF0EC]">Delete</button>
                    </div>
                </li>
            @empty
                <li class="p-6 text-sm text-[#686868]">No countries yet.</li>
            @endforelse
        </ul>
    </section>

    @if ($showEditor)
        <div class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="country-editor-title">
            <div class="absolute inset-0 bg-black/50" wire:click="resetEditor"></div>
            <form wire:submit="save" class="relative w-full max-w-lg bg-white rounded-2xl p-6 shadow-2xl space-y-4">
                <h3 id="country-editor-title" class="text-lg font-black text-[#111111]">{{ $editingId ? 'Edit country' : 'New country' }}</h3>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="country-name" class="{{ $label }}">Name</label>
                        <input id="country-name" type="text" wire:model="name" maxlength="60" class="{{ $input }}">
                        @error('name')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="country-name-fr" class="{{ $label }}">Name in French (optional)</label>
                        <input id="country-name-fr" type="text" wire:model="nameFr" maxlength="60" class="{{ $input }}">
                        @error('nameFr')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="country-demonym" class="{{ $label }}">People or products are called</label>
                        <input id="country-demonym" type="text" wire:model="demonym" maxlength="40" placeholder="e.g. Ghanaian" class="{{ $input }}">
                        @error('demonym')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="country-code" class="{{ $label }}">2-letter country code</label>
                        <input id="country-code" type="text" wire:model="code" maxlength="2" placeholder="e.g. GH" class="{{ $input }} uppercase">
                        @error('code')<p class="{{ $error }}">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="country-tagline" class="{{ $label }}">Short tagline (optional)</label>
                    <input id="country-tagline" type="text" wire:model="tagline" maxlength="120" class="{{ $input }}">
                    @error('tagline')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="country-desc" class="{{ $label }}">Text on the country page banner (optional)</label>
                    <textarea id="country-desc" wire:model="bannerDescription" rows="2" maxlength="300" class="{{ $input }}"></textarea>
                    @error('bannerDescription')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="country-theme" class="{{ $label }}">Home tile colour</label>
                    <select id="country-theme" wire:model="theme" class="{{ $input }}">
                        <option value="green">Green</option>
                        <option value="yellow">Yellow</option>
                    </select>
                </div>
                <div>
                    <label for="country-tile" class="{{ $label }}">Home tile picture</label>
                    @if ($currentTile && ! $tileImage)
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ asset($currentTile) }}" alt="" class="size-14 rounded-xl bg-[#F6F6F6] object-contain">
                            <button type="button" wire:click="removeImage('image')" class="text-xs font-bold text-[#DF2600] underline">Remove picture</button>
                        </div>
                    @endif
                    <input id="country-tile" type="file" wire:model="tileImage" accept="image/png,image/jpeg,image/webp" class="{{ $input }}">
                    <p class="mt-1 text-[11px] text-[#686868]">A PNG or WebP with a transparent background looks best. Without a picture the country has no tile on the home page.</p>
                    @error('tileImage')<p class="{{ $error }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="country-banner" class="{{ $label }}">Country page banner picture (optional)</label>
                    @if ($currentBanner && ! $bannerImage)
                        <div class="mb-2 flex items-center gap-3">
                            <img src="{{ asset($currentBanner) }}" alt="" class="h-14 rounded-xl bg-[#F6F6F6] object-cover">
                            <button type="button" wire:click="removeImage('banner_image')" class="text-xs font-bold text-[#DF2600] underline">Remove picture</button>
                        </div>
                    @endif
                    <input id="country-banner" type="file" wire:model="bannerImage" accept="image/png,image/jpeg,image/webp" class="{{ $input }}">
                    @error('bannerImage')<p class="{{ $error }}">{{ $message }}</p>@enderror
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
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="country-delete-title">
            <div class="absolute inset-0 bg-black/50" wire:click="$set('deletingId', null)"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl p-6 shadow-2xl">
                <h3 id="country-delete-title" class="text-lg font-black text-[#111111]">Delete this country?</h3>
                <p class="mt-2 text-sm text-[#686868]">Only a country with no products and no recipes can be deleted. To take one off the store for now, use Hide instead.</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="$set('deletingId', null)" class="px-4 py-2.5 rounded-xl border border-[#EEEEEE] text-sm font-bold text-[#111111]">Keep it</button>
                    <button type="button" wire:click="delete" style="background-color: #DF2600;" class="px-4 py-2.5 rounded-xl text-white text-sm font-extrabold">Delete</button>
                </div>
            </div>
        </div>
    @endif
</div>
