<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer reviews shown in the homepage "Why customers return" slideshow,
 * starting with the four that were written into the page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->text('quote');
            $table->text('quote_fr')->nullable();
            $table->string('author');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('reviews')->insert(collect([
            ['Food has always been how I show love. It’s how I keep my family close, no matter where we are in the world.', 'Rwame Okafor'],
            ['Fresh, familiar and always packed with care. Finding genuine ingredients here made all the difference.', 'Amara Diallo'],
            ['I found all the ingredients I missed from home. Prompt delivery and authentic flavours every time.', 'Kofi Mensah'],
            ['Reliable delivery and a brilliant range. Everything arrived fresh and beautifully packaged.', 'Fatima Al-Hassan'],
        ])->map(fn ($r, $i) => ['quote' => $r[0], 'author' => $r[1], 'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
