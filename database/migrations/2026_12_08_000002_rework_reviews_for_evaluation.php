<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 3: the review keeps the GitHub action, the consequence, the time and the section 6 metrics;
 * comments and the concept question get their own tables. The MVP reviews (test data) are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reviews');

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pull_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->text('general_comment')->nullable();
            $table->text('consequence');
            $table->unsignedInteger('time_spent_seconds');
            $table->unsignedInteger('reference_time_seconds');
            $table->decimal('speed_ratio', 6, 2);
            $table->string('status')->index();

            // Section 6 metrics, filled by the evaluation (rates and scores from 0 to 1).
            $table->unsignedSmallInteger('issues_total')->nullable();
            $table->unsignedSmallInteger('issues_found')->nullable();
            $table->decimal('detection_rate', 4, 3)->nullable();
            $table->unsignedSmallInteger('false_positive_count')->nullable();
            $table->decimal('explanation_score', 4, 3)->nullable();
            $table->decimal('severity_accuracy', 4, 3)->nullable();
            $table->boolean('verdict_correct')->nullable();
            $table->decimal('comment_quality', 4, 3)->nullable();
            $table->decimal('prioritization_score', 4, 3)->nullable();
            $table->decimal('noise_ratio', 6, 3)->nullable();
            $table->decimal('actionability_score', 4, 3)->nullable();
            $table->decimal('concept_answer_score', 4, 3)->nullable();
            // Only dev_3 (feature 7).
            $table->decimal('depth_score', 4, 3)->nullable();
            $table->decimal('final_score', 3, 1)->nullable();
            $table->boolean('passed')->nullable();
            $table->text('feedback')->nullable();
            $table->string('evaluated_by')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->text('evaluation_error')->nullable();
            $table->timestamps();
        });

        Schema::create('review_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('file');
            $table->unsignedInteger('line_start');
            $table->unsignedInteger('line_end');
            $table->string('severity');
            $table->text('body');
            $table->text('suggested_fix')->nullable();
            // Filled by the evaluation.
            $table->string('matched_issue_id')->nullable();
            $table->boolean('is_alternative')->nullable();
            $table->boolean('is_false_positive')->nullable();
            $table->boolean('explanation_correct')->nullable();
            $table->boolean('severity_correct')->nullable();
            $table->decimal('quality_score', 4, 3)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('concept_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->decimal('score', 4, 3)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concept_questions');
        Schema::dropIfExists('review_comments');
        Schema::dropIfExists('reviews');

        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pull_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('verdict');
            $table->jsonb('comments');
            $table->unsignedSmallInteger('issues_total');
            $table->unsignedSmallInteger('issues_found');
            $table->unsignedSmallInteger('false_positives');
            $table->boolean('verdict_correct');
            $table->decimal('score', 3, 1);
            $table->timestamps();
        });
    }
};
