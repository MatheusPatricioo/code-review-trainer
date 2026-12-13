<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 13, self-explanation: what the code does and why I approve or reject it, written before the verdict,
 * and the validator's judgement of it (separate from the verdict).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            // Null on the reviews sent before feature 13.
            $table->text('self_explanation')->nullable();
            $table->boolean('self_explanation_correct')->nullable();
            $table->text('self_explanation_feedback')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropColumn(['self_explanation', 'self_explanation_correct', 'self_explanation_feedback']);
        });
    }
};
