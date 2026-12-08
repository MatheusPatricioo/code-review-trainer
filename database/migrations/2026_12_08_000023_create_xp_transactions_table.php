<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 8 (spec 8.8 and 9.2): every XP gain and loss, with the reason and the balance after it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('level');
            // review, exercise, lesson or level_exam, and the id of that record.
            $table->string('source');
            $table->unsignedBigInteger('source_id');
            // Positive, zero (a neutral review) or negative.
            $table->integer('amount');
            $table->string('reason');
            // The part of the amount that came from a bonus.
            $table->integer('bonus')->default(0);
            $table->unsignedInteger('balance_after');
            $table->timestamps();
            $table->unique(['source', 'source_id']);
            $table->index(['track', 'level', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_transactions');
    }
};
