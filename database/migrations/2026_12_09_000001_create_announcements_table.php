<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Announcement ticker messages, managed from the Admin App (Homepage Banners page).
 * Existing messages from the old Store Controls fields are carried over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('message', 200);
            $table->string('message_fr', 200)->nullable();
            $table->string('link', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        $defaults = [
            1 => ['Shop more, earn more! Get $3 in rewards for every $100 you spend.', '/account/rewards'],
            2 => ['Your next grocery shop comes with a little something extra. Earn rewards every time you shop.', '/account/rewards'],
            3 => ['Your favourite African and Caribbean groceries, with rewards to look forward to.', '/shop'],
            4 => ['Convenient grocery shopping, delivered to your door. Shop your favourites today.', '/shop'],
        ];

        $stored = Schema::hasTable('settings')
            ? DB::table('settings')->whereIn('key', collect(range(1, 4))->flatMap(fn ($n) => ["marquee_message_{$n}", "marquee_link_{$n}"])->all())->pluck('value', 'key')
            : collect();

        $now = now();
        $order = 0;
        foreach ($defaults as $n => [$message, $link]) {
            $text = trim((string) ($stored["marquee_message_{$n}"] ?? $message));
            if ($text === '') {
                continue;
            }

            DB::table('announcements')->insert([
                'message' => $text,
                'link' => trim((string) ($stored["marquee_link_{$n}"] ?? $link)) ?: null,
                'is_active' => true,
                'sort_order' => ++$order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
