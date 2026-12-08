<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FAQs managed from the Admin App. Answers may contain tokens such as {pickup_minutes}
 * that are replaced with the live store settings when the page is shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('question_fr')->nullable();
            $table->text('answer_fr')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_listed')->default(true);
            $table->timestamps();
        });

        $fr = json_decode((string) @file_get_contents(lang_path('fr.json')), true) ?: [];

        // [English question, English answer with :placeholders, placeholder => token]
        $rows = [
            // Approved copy from the client's FAQ reference (customer-facing answers only).
            ['What is Ìsalèè Èkò?', "Ìsalèè Èkò is an African and Caribbean grocery store in Saint John, New Brunswick, Canada. We bring together familiar groceries, ingredients, snacks, drinks and other everyday essentials from across Africa and the Caribbean, making them easier to find while you're away from home.", []],
            ['Where is Ìsalèè Èkò located?', "We're located at 333 Main St, Saint John, NB E2K 1J1, Canada.", []],
            ['When did Ìsalèè Èkò open?', 'Ìsalèè Èkò officially opened in March 2024.', []],
            ['What does the name Ìsalèè Èkò mean?', 'The name is inspired by Isale Eko, the historic heart of Lagos Island in Nigeria. It reflects the history, markets, everyday life and cultural connections that inspired the store.', []],
            ['Does Ìsalèè Èkò sell Nigerian products only?', "Not at all! While our story has strong roots in Lagos, Ìsalèè Èkò brings together food products from different parts of Africa and the Caribbean.\n\nWe're here for anyone looking for familiar ingredients, exploring new flavours or simply discovering something different.", []],
            ['Who can shop at Ìsalèè Èkò?', "Everyone is welcome! Whether you're looking for ingredients you grew up with, trying an African or Caribbean recipe for the first time, or simply curious about something new, we'd be happy to help you find what you need.", []],
            ['Can I shop online?', "Yes! You can browse our products and place orders through our website. It's a convenient way to shop for your favourite African and Caribbean groceries without having to visit the store in person.", []],
            ['What does "The Lagos Spirit, Alive in Canada" mean?', "It's a reflection of the cultural inspiration behind Ìsalèè Èkò. Our roots connect to Lagos, but our shelves and community bring together flavours and food traditions from across Africa and the Caribbean, right here in Canada.", []],
            ['How do I place an order?', 'Add what you need to your basket, go to checkout, choose Pickup, pick a time and pay. You will get a confirmation email with your order number.', []],
            ['Can I have my order delivered?', '{delivery_status}', []],
            ['How does pickup work?', 'Choose a pickup time at checkout. Your earliest time is about :minutes minutes after you order. Bring your order number or confirmation email when you collect.', [':minutes' => '{pickup_minutes}']],
            ['What if an item is out of stock?', 'We will offer you a substitute and you have about :minutes minutes to accept or decline it.', [':minutes' => '{substitution_minutes}']],
            ['How do I earn rewards?', 'Sign in when you shop and you earn rewards on every order. You can see your balance and use it on your next shop from your account.', []],
            ['Something is wrong with my order. What do I do?', 'Tell us as soon as you can. For food and perishable items please report it within :hours hours. Use the Report a problem page and the team will sort it out.', [':hours' => '{perishable_hours}']],
            ['How do I contact you?', 'Use the Help & Contact page, email :email, or call :phone.', [':email' => '{support_email}', ':phone' => '{support_phone}']],
        ];

        $now = now();
        foreach ($rows as $i => [$question, $answer, $tokens]) {
            DB::table('faqs')->insert([
                'question' => $question,
                'answer' => strtr($answer, $tokens),
                'question_fr' => $fr[$question] ?? null,
                'answer_fr' => isset($fr[$answer]) ? strtr($fr[$answer], $tokens) : null,
                'sort_order' => $i + 1,
                'is_listed' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
