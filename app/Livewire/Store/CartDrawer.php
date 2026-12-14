<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\BuildsBasketToBudget;
use App\Livewire\Store\Concerns\SavesToWishlist;
use App\Services\Baskets\BudgetBuilder;
use App\Support\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    use BuildsBasketToBudget, SavesToWishlist;

    #[On('cart-add')]
    public function add(int $variation, int $quantity = 1): void
    {
        if (app(Cart::class)->add($variation, $quantity)) {
            $this->dispatch('cart-open');
        }

        $this->broadcastCount();
    }

    /**
     * @param  array<int, int>  $variations
     */
    #[On('cart-add-many')]
    public function addMany(array $variations): void
    {
        $cart = app(Cart::class);
        $added = false;

        foreach (array_slice(array_unique($variations), 0, 50) as $id) {
            $added = $cart->add((int) $id) || $added;
        }

        if ($added) {
            $this->dispatch('cart-open');
        }

        $this->broadcastCount();
    }

    public function increment(int $variation): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($variation, $cart->quantity($variation) + 1);
        $this->broadcastCount();
    }

    public function decrement(int $variation): void
    {
        $cart = app(Cart::class);
        $cart->setQuantity($variation, $cart->quantity($variation) - 1);
        $this->broadcastCount();
    }

    public function toggle(int $variation): void
    {
        app(Cart::class)->toggle($variation);
    }

    public function remove(int $variation): void
    {
        app(Cart::class)->remove($variation);
        $this->broadcastCount();
    }

    public function toggleAll(): void
    {
        $cart = app(Cart::class);
        $cart->selectAll(! $cart->lines()->every->selected);
    }

    public function removeSelected(): void
    {
        $cart = app(Cart::class);
        $cart->remove(...$cart->lines()->filter->selected->keys()->all());
        $this->broadcastCount();
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        // Re-render when the basket changes elsewhere on the page (e.g. "Add all ingredients").
    }

    protected function budgetPeer(): string
    {
        return CartPage::class;
    }

    private function broadcastCount(): void
    {
        $this->dispatch('cart-updated', count: app(Cart::class)->count());
    }

    public function render()
    {
        $cart = app(Cart::class);
        $lines = $cart->lines();

        return view('livewire.store.cart-drawer', [
            'lines' => $lines,
            'wishlisted' => $this->wishlistedProductIds(),
            'subtotal' => $cart->subtotalCents($lines),
            'canCheckout' => $cart->checkoutLines($lines)->isNotEmpty(),
            'budget' => app(BudgetBuilder::class)->status(),
            'budgetSuggestions' => app(BudgetBuilder::class)->suggestions(),
        ]);
    }
}
