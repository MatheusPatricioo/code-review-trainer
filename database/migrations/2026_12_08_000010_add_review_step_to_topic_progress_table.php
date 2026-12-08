<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spaced repetition (spec, section 8.5): which of the growing intervals the topic is on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('topic_progress', function (Blueprint $table): void {
            $table->unsignedTinyInteger('review_step')->default(0)->after('next_review_at');
        });
    }

    public function down(): void
    {
        Schema::table('topic_progress', function (Blueprint $table): void {
            $table->dropColumn('review_step');
        });
    }
};
