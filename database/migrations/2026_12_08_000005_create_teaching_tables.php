<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 5 (teaching mode, spec 9.2): lessons, mistake summaries (one review, or several when consolidated)
 * and the exercises of each round of a lesson.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            // The failed review that started the lesson.
            $table->foreignId('review_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('track');
            $table->string('level');
            $table->string('domain');
            $table->string('topic');
            // The difficulty of the failed pull request: where the exercise ramp ends and the final pull request sits.
            $table->unsignedTinyInteger('difficulty');
            $table->string('status')->index();
            // A new round (summary, reinforcement and exercises) starts when I do not master the topic.
            $table->unsignedSmallInteger('round')->default(1);
            $table->text('explanation')->nullable();
            $table->text('reinforcement')->nullable();
            $table->foreignId('final_pull_request_id')->nullable()->constrained('pull_requests')->nullOnDelete();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mistake_summaries', function (Blueprint $table): void {
            $table->id();
            // Null on a consolidated summary, which spans several reviews.
            $table->foreignId('lesson_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('round')->nullable();
            $table->string('domain')->nullable();
            $table->string('topic')->nullable();
            $table->jsonb('what_went_wrong');
            $table->text('why_it_matters');
            $table->jsonb('what_to_know');
            $table->jsonb('how_to_recognize');
            // Consolidated summaries only: the exercise plan to get back to the level.
            $table->jsonb('exercise_plan')->nullable();
            // The mistake came from not understanding what the code does: the lesson gets a reading exercise.
            $table->boolean('misread_code')->default(false);
            $table->boolean('overcome')->default(false);
            $table->boolean('consolidated')->default(false);
            $table->string('generated_by');
            $table->timestamps();
        });

        Schema::create('mistake_summary_review', function (Blueprint $table): void {
            $table->foreignId('mistake_summary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->primary(['mistake_summary_id', 'review_id']);
        });

        Schema::create('exercises', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('round');
            $table->unsignedTinyInteger('position');
            $table->string('type');
            $table->unsignedTinyInteger('difficulty');
            $table->text('statement');
            // Code exercises: what opens in the editor. write_test: the buggy code under test.
            $table->text('starting_code')->nullable();
            // Hidden: the PHPUnit tests that check my code, the reference solution and,
            // for write_test, the fixed code my test must pass against.
            $table->text('hidden_tests')->nullable();
            $table->text('solution')->nullable();
            $table->text('fixed_code')->nullable();
            $table->foreignId('reading_exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->index();
            $table->text('rejection_reason')->nullable();
            $table->string('generated_by');
            $table->string('validated_by')->nullable();
            // My last answer and its correction.
            $table->text('answer')->nullable();
            $table->jsonb('check_result')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('feedback')->nullable();
            $table->string('answer_status')->nullable();
            $table->string('evaluated_by')->nullable();
            $table->text('evaluation_error')->nullable();
            $table->timestamps();
        });

        Schema::table('reviews', function (Blueprint $table): void {
            // Failed review waiting for its lesson (spec, section 7). Set by a listener of ReviewEvaluated.
            $table->boolean('needs_lesson')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropColumn('needs_lesson');
        });
        Schema::dropIfExists('exercises');
        Schema::dropIfExists('mistake_summary_review');
        Schema::dropIfExists('mistake_summaries');
        Schema::dropIfExists('lessons');
    }
};
