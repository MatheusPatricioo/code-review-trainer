<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dev 3 deep dive (spec 4.1 and 9.2): my text, then up to three follow-up questions, one at a time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deep_dives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->float('depth_score')->nullable();
            $table->text('feedback')->nullable();
            $table->jsonb('concepts_covered')->nullable();
            $table->float('technical_accuracy')->nullable();
            $table->float('trade_offs')->nullable();
            $table->string('evaluated_by')->nullable();
            // Why the last follow-up question could not be written; the page offers to ask again.
            $table->text('follow_up_error')->nullable();
            $table->timestamps();
        });

        Schema::create('follow_up_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deep_dive_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->text('question');
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->float('score')->nullable();
            $table->text('feedback')->nullable();
            $table->string('asked_by');
            $table->timestamps();
            $table->unique(['deep_dive_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_questions');
        Schema::dropIfExists('deep_dives');
    }
};
