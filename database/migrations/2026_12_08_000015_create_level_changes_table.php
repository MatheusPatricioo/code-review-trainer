<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 7 (spec 8.4 and 9.2): every level change with its reason, and on the settings when the current level
 * started and the demotion watch (the difficulty went down first; the level only goes down if that does not solve it).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_changes', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('from_level');
            $table->string('to_level');
            // promotion, demotion or placement.
            $table->string('reason');
            $table->string('demotion_reason')->nullable();
            // The review that caused a demotion.
            $table->foreignId('review_id')->nullable()->constrained()->nullOnDelete();
            // Snapshot for the page: what I mastered (promotion) or what to reinforce (demotion).
            $table->jsonb('summary');
            $table->timestamps();
        });

        Schema::table('training_settings', function (Blueprint $table): void {
            // Null until the level changes for the first time: then the criteria only count reviews since this moment.
            $table->timestamp('level_started_at')->nullable();
            $table->string('demotion_watch_reason')->nullable();
            $table->unsignedSmallInteger('demotion_watch_reviews')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            $table->dropColumn(['level_started_at', 'demotion_watch_reason', 'demotion_watch_reviews']);
        });

        Schema::dropIfExists('level_changes');
    }
};
