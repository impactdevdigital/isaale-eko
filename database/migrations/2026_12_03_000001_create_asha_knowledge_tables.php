<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asha's knowledge: answers staff write (Admin, Asha Knowledge), and the
 * questions she could not answer, for staff to fill in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asha_knowledge', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->text('answer');
            $table->text('answer_fr')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('asha_unanswered', function (Blueprint $table) {
            $table->id();
            $table->text('question');
            $table->string('normalized', 191)->index();
            $table->string('reason', 30)->default('no_answer'); // no_answer | no_recipe
            $table->unsignedInteger('times_asked')->default(1);
            $table->timestamp('last_asked_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asha_unanswered');
        Schema::dropIfExists('asha_knowledge');
    }
};
