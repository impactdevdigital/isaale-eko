<?php

namespace App\Console\Commands;

use App\Models\AnalyticsEvent;
use App\Models\ProductVariation;
use App\Models\Recipe;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Fills the admin Analytics screen with believable shopper activity so the
 * page can be shown and tested on staging. It writes only to analytics_events
 * (never real orders or customers) and tags every row with a "demo-" session id
 * so it can be removed again with --clear. It refuses to run on production.
 */
class AnalyticsDemo extends Command
{
    protected $signature = 'analytics:demo {--days=60 : How many days back to fill} {--clear : Only remove earlier demo data} {--fresh : Remove earlier demo data first} {--seed=2026 : Random seed, so a run can be repeated}';

    protected $description = 'Fill the Analytics screen with demo shopper activity (staging and local only)';

    private const SEARCHES = ['egusi', 'plantain', 'palm oil', 'garri', 'yam', 'jollof', 'scotch bonnet', 'pounded yam', 'ogbono', 'rice', 'beans', 'suya spice', 'cassava', 'ackee', 'fufu', 'moi moi', 'stockfish', 'maggi'];

    private const NO_RESULTS = ['bitter leaf', 'ugu', 'goat meat', 'agidi', 'kenkey', 'zobo'];

    private const PAGES = ['/', '/shop', '/kitchen', '/about', '/community', '/faqs', '/delivery-pickup', '/shop?sort=new', '/shop?sort=bestsellers'];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refusing to run on production.');

            return self::FAILURE;
        }

        if ($this->option('clear') || $this->option('fresh')) {
            $removed = AnalyticsEvent::where('session_id', 'like', 'demo-%')->delete();
            $this->info("Removed {$removed} earlier demo events.");

            if ($this->option('clear')) {
                return self::SUCCESS;
            }
        }

        mt_srand((int) $this->option('seed'));

        $variations = ProductVariation::with('product.category', 'product.country')
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->where('price_cents', '>', 0)
            ->get();

        if ($variations->isEmpty()) {
            $this->error('There are no active products to base the demo on. Copy the catalogue to staging first.');

            return self::FAILURE;
        }

        $recipes = Recipe::approved()->get(['id', 'name']);
        $tz = config('shop.timezone', 'America/Moncton');
        $today = CarbonImmutable::now($tz)->startOfDay();
        $days = max(1, min(120, (int) $this->option('days')));
        $rows = [];
        $sessions = 0;
        $orders = 0;

        for ($d = $days - 1; $d >= 0; $d--) {
            $day = $today->subDays($d);
            $weekend = $day->isWeekend() ? 1.3 : 1.0;
            $growth = 0.6 + 0.4 * (($days - $d) / $days);          // activity builds over the period
            $visitors = (int) round(mt_rand(35, 90) * $weekend * $growth);

            for ($v = 0; $v < $visitors; $v++) {
                $sessionId = 'demo-'.$day->format('Ymd').'-'.$v.'-'.dechex(mt_rand());
                $t = $day->addMinutes(mt_rand(7 * 60, 22 * 60 + 30))->utc();
                $emit = function (string $name, array $props = []) use (&$rows, &$t, $sessionId) {
                    $t = $t->addSeconds(mt_rand(8, 140));
                    $rows[] = [
                        'name' => $name,
                        'user_id' => null,
                        'session_id' => $sessionId,
                        'locale' => mt_rand(1, 100) <= 9 ? 'fr' : 'en',
                        'properties' => $props ? json_encode($props) : null,
                        'created_at' => $t->format('Y-m-d H:i:s'),
                    ];
                };
                $chance = fn (int $percent) => mt_rand(1, 100) <= $percent;
                $item = function (ProductVariation $variation, int $quantity = 1) {
                    return [
                        'item_id' => (string) ($variation->sku ?: $variation->id),
                        'item_name' => $variation->product?->name,
                        'item_variant' => $variation->name,
                        'item_category' => $variation->product?->category?->name,
                        'item_origin' => $variation->product?->country?->name,
                        'price' => round($variation->price_cents / 100, 2),
                        'quantity' => $quantity,
                    ];
                };
                $sessions++;

                foreach (array_slice(self::PAGES, mt_rand(0, count(self::PAGES) - 3), mt_rand(1, 3)) as $path) {
                    $emit('page_view', ['path' => $path, 'route' => null]);
                }

                if ($chance(26)) {
                    if ($chance(14)) {
                        $emit('search_no_results', ['search_term' => self::NO_RESULTS[array_rand(self::NO_RESULTS)]]);
                    } else {
                        $emit('search', ['search_term' => self::SEARCHES[array_rand(self::SEARCHES)], 'results' => mt_rand(1, 18)]);
                    }
                }
                if ($chance(30)) {
                    $emit('select_category', ['category' => $variations->random()->product?->category?->name ?? 'Grains & cereals']);
                }
                if ($chance(16)) {
                    $emit('select_country', ['country' => ['nigeria', 'ghana', 'jamaica', 'cameroon'][mt_rand(0, 3)], 'source' => 'filter']);
                }
                if ($recipes->isNotEmpty() && $chance(22)) {
                    $recipe = $recipes->random();
                    $emit('view_recipe', ['recipe_id' => $recipe->id, 'recipe_name' => $recipe->name]);
                }
                if ($chance(8)) {
                    $emit('view_content', ['content_type' => 'story', 'content_id' => mt_rand(1, 6), 'title' => 'Food story']);
                }

                $viewed = collect();
                if ($chance(58)) {
                    foreach (range(1, mt_rand(1, 4)) as $_) {
                        $variation = $variations->random();
                        $viewed->push($variation);
                        $emit('view_item', ['currency' => 'CAD', 'value' => round($variation->price_cents / 100, 2), 'items' => [$item($variation)]]);
                    }
                }

                if ($viewed->isEmpty() || ! $chance(38)) {
                    continue;
                }

                // Added to the basket.
                $lines = $viewed->unique('id')->take(mt_rand(1, 4))->map(fn ($variation) => $item($variation, mt_rand(1, 3)))->values()->all();
                foreach ($lines as $line) {
                    $emit('add_to_cart', ['currency' => 'CAD', 'value' => round($line['price'] * $line['quantity'], 2), 'items' => [$line]]);
                }
                if ($chance(18)) {
                    $emit('remove_from_cart', ['currency' => 'CAD', 'value' => $lines[0]['price'], 'items' => [$lines[0]]]);
                }

                // Roughly half of baskets are abandoned before checkout.
                if (! $chance(52)) {
                    continue;
                }

                $value = round(array_sum(array_map(fn ($l) => $l['price'] * $l['quantity'], $lines)), 2);
                $emit('begin_checkout', ['currency' => 'CAD', 'value' => $value, 'items' => $lines]);

                if (! $chance(92)) {
                    continue;
                }
                $emit('select_fulfilment', ['method' => 'pickup']);
                $emit('view_pickup_slots', ['available_slots' => mt_rand(4, 14)]);

                // Another third drop out before paying.
                if (! $chance(68)) {
                    continue;
                }
                $emit('select_pickup_slot', ['date' => $day->addDay()->format('Y-m-d')]);
                $method = ['card', 'card', 'card', 'apple_pay', 'google_pay', 'etransfer'][mt_rand(0, 5)];
                $emit('payment_attempted', ['payment_type' => $method, 'value' => $value]);

                if ($chance(6)) {
                    $emit('payment_failed', ['payment_type' => $method]);

                    continue;
                }
                $emit('payment_successful', ['payment_type' => $method, 'value' => $value]);
                $emit('purchase', [
                    'transaction_id' => 'DEMO-'.$day->format('md').'-'.str_pad((string) ++$orders, 4, '0', STR_PAD_LEFT),
                    'currency' => 'CAD',
                    'value' => $value,
                    'shipping' => 0,
                    'payment_type' => $method,
                    'fulfilment' => 'pickup',
                    'items' => $lines,
                ]);
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            AnalyticsEvent::insert($chunk);
        }

        $this->info(sprintf('Added %d events for %d visitor sessions over %d days (%d demo orders).', count($rows), $sessions, $days, $orders));
        $this->line('Remove them later with: php artisan analytics:demo --clear');

        return self::SUCCESS;
    }
}
