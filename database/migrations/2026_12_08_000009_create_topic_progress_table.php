<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 6 (spec 9.2): how I am doing on each topic of each level, updated after every evaluated review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topic_progress', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('level');
            $table->string('domain');
            $table->string('topic');
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('wrong_count')->default(0);
            $table->decimal('average_score', 4, 2)->default(0);
            $table->timestamp('last_trained_at')->nullable();
            $table->timestamp('next_review_at')->nullable();
            $table->boolean('mastered')->default(false);
            $table->timestamps();

            $table->unique(['track', 'level', 'domain', 'topic']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topic_progress');
    }
};
