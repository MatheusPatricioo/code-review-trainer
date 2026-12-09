<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 9 (spec 4.2): each track has its own progress. The columns of training_settings keep the state of the active
 * track; this column keeps the saved state of the other tracks, restored when I switch back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            // Track => {difficulty, difficulty_streak, focus_domains, level_started_at, demotion_watch_reason, demotion_watch_reviews}.
            $table->jsonb('track_states')->default('{}');
        });
    }

    public function down(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            $table->dropColumn('track_states');
        });
    }
};
