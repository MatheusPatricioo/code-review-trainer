<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 13: the spaced repetition history of each topic, one row per evaluated review, for the reports.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topic_review_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('topic_progress_id')->constrained('topic_progress')->cascadeOnDelete();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->boolean('passed');
            // Whether the topic was due for review when I reviewed it: only a due review moves the ladder up.
            $table->boolean('was_due');
            // The step and the next review after this review.
            $table->unsignedTinyInteger('review_step');
            $table->timestamp('next_review_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topic_review_events');
    }
};
