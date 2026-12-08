<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The level exam (spec 8.3 and 9.2): each attempt has a fixed number of pull requests, split into the core and the adaptive part.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('level_exam_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('level');
            $table->string('status');
            $table->float('core_score')->nullable();
            $table->float('adaptive_score')->nullable();
            $table->float('total_score')->nullable();
            // [{domain, topic}] of the failed reviews, for the reinforcement.
            $table->jsonb('failed_topics')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('level_exam_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('level_exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('part');
            $table->unsignedSmallInteger('position');
            $table->string('domain');
            // Null in the core: any topic of the domain.
            $table->string('topic')->nullable();
            $table->unsignedTinyInteger('difficulty');
            // A pull request is never used by two exams.
            $table->foreignId('pull_request_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('generation_requested_at')->nullable();
            $table->timestamps();
        });

        Schema::table('level_changes', function (Blueprint $table): void {
            $table->foreignId('level_exam_attempt_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('level_changes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('level_exam_attempt_id');
        });

        Schema::dropIfExists('level_exam_items');
        Schema::dropIfExists('level_exam_attempts');
    }
};
