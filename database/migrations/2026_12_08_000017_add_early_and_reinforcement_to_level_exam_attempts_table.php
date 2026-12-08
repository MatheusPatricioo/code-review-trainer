<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec, sections 4.3 and 8.3: an exam asked for before it unlocked is early, and a failed exam keeps the reviews whose
 * lessons are the mandatory reinforcement (one per failed topic).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('level_exam_attempts', function (Blueprint $table): void {
            $table->boolean('early')->default(false);
            $table->jsonb('reinforcement_review_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('level_exam_attempts', function (Blueprint $table): void {
            $table->dropColumn(['early', 'reinforcement_review_ids']);
        });
    }
};
