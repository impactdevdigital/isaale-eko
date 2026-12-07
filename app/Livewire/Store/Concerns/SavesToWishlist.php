<?php

namespace App\Livewire\Store\Concerns;

use App\Models\ProductVariation;
use Illuminate\Support\Facades\Auth;

/**
 * "Add to wishlist" for lines in the basket (drawer and basket page).
 * Signed-in shoppers save or unsave straight away. A guest is asked to sign
 * in first, and the product they chose is saved the moment they do.
 */
trait SavesToWishlist
{
    public function toggleWishlist(int $variation): void
    {
        $product = ProductVariation::with('product')->find($variation)?->product;

        if (! $product) {
            return;
        }

        if (! $user = Auth::user()) {
            session(['wishlist.pending' => $product->id]);
            $this->dispatch('sign-in-open');

            return;
        }

        $user->wishlist()->toggle($product->id);
    }

    /** Ids of the products the signed-in shopper has saved. @return array<int, int> */
    protected function wishlistedProductIds(): array
    {
        return Auth::user()?->wishlist()->pluck('products.id')->all() ?? [];
    }
}
