<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ProductVariation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates sample customers and orders so the admin Orders, Customers and reports
 * screens have something to show on staging. Every row is marked (DEMO- order
 * numbers, @demo.isaleeeko.test emails) so --clear removes exactly what was added.
 * Refuses to run on production.
 */
class OrdersDemo extends Command
{
    protected $signature = 'orders:demo {--count=60 : Orders to create} {--days=45 : How many days back} {--clear : Only remove earlier demo data} {--seed=7}';

    protected $description = 'Add sample customers and orders (staging and local only)';

    private const NAMES = ['Adaeze Okafor', 'Tunde Bakare', 'Grace Mensah', 'Kwame Asante', 'Funmi Adeyemi', 'Chidi Eze', 'Marcia Campbell', 'Daniel Brown', 'Amara Nwosu', 'Yusuf Bello', 'Sade Johnson', 'Kofi Boateng'];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refusing to run on production.');

            return self::FAILURE;
        }

        $orders = Order::where('number', 'like', 'DEMO-%')->delete();
        $users = User::where('email', 'like', '%@demo.isaleeeko.test')->delete();
        if ($orders || $users) {
            $this->info("Removed {$orders} demo orders and {$users} demo customers.");
        }
        if ($this->option('clear')) {
            return self::SUCCESS;
        }

        mt_srand((int) $this->option('seed'));
        $variations = ProductVariation::with('product')->where('price_cents', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))->get();
        if ($variations->isEmpty()) {
            $this->error('No active products. Copy the catalogue to staging first.');

            return self::FAILURE;
        }

        $customers = collect(self::NAMES)->map(fn ($name) => User::create([
            'name' => $name,
            'email' => Str::slug($name, '.').'@demo.isaleeeko.test',
            'password' => bcrypt(Str::random(24)),
            'email_verified_at' => now(),
        ]));

        $tz = config('shop.timezone', 'America/Moncton');
        $days = max(1, (int) $this->option('days'));
        $count = max(1, (int) $this->option('count'));
        $made = 0;

        for ($i = 1; $i <= $count; $i++) {
            $placed = CarbonImmutable::now($tz)->subDays(mt_rand(0, $days - 1))->setTime(mt_rand(8, 20), mt_rand(0, 59))->utc();
            if ($placed->isFuture()) {
                $placed = CarbonImmutable::now()->subHours(2);
            }
            $customer = $customers->random();
            $lines = $variations->random(min($variations->count(), mt_rand(1, 6)))->map(function ($v) {
                $qty = mt_rand(1, 3);

                return [$v, $qty];
            });
            $subtotal = $lines->sum(fn ($l) => $l[0]->price_cents * $l[1]);
            $method = ['card', 'card', 'card', 'apple_pay', 'google_pay', 'etransfer', 'in_store'][mt_rand(0, 6)];
            $age = $placed->diffInHours(now());
            $roll = mt_rand(1, 100);

            [$status, $fulfilment, $paidAt] = match (true) {
                $roll <= 5 => [Order::STATUS_CANCELLED, null, null],
                $roll <= 8 && $age > 72 => [Order::STATUS_UNCOLLECTED, null, $placed],
                $age < 3 => [$method === 'in_store' ? Order::STATUS_PLACED : Order::STATUS_PAID, null, $placed],
                $age < 24 => [Order::STATUS_PAID, mt_rand(0, 1) ? Order::FULFILMENT_PREPARING : Order::FULFILMENT_READY, $placed],
                default => [Order::STATUS_PAID, Order::FULFILMENT_COMPLETED, $placed],
            };

            $pickup = $placed->addDay()->setTime(mt_rand(10, 17), 0);
            $order = Order::create([
                'number' => 'DEMO-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'user_id' => $customer->id,
                'status' => $status,
                'fulfilment_status' => $fulfilment,
                'fulfilment' => 'pickup',
                'contact_name' => $customer->name,
                'contact_email' => $customer->email,
                'pickup_starts_at' => $pickup,
                'pickup_ends_at' => $pickup->addMinutes(30),
                'subtotal_cents' => $subtotal,
                'total_cents' => $subtotal,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'cancelled_at' => $status === Order::STATUS_CANCELLED ? $placed->addHour() : null,
                'placed_at' => $placed,
                'created_at' => $placed,
                'updated_at' => $placed,
            ]);

            foreach ($lines as [$v, $qty]) {
                $order->items()->create([
                    'product_id' => $v->product_id,
                    'product_variation_id' => $v->id,
                    'name' => $v->product->name,
                    'variation_name' => $v->name,
                    'unit_price_cents' => $v->price_cents,
                    'quantity' => $qty,
                    'line_total_cents' => $v->price_cents * $qty,
                ]);
            }
            $made++;
        }

        $this->info("Added {$made} demo orders for {$customers->count()} demo customers.");
        $this->line('Remove them with: php artisan orders:demo --clear');

        return self::SUCCESS;
    }
}
