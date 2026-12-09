<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 9 (spec 4.2 and 9.2): concept and scenario challenges of the AI track, with a hidden answer key checked by the
 * independent validator, and my answer with the "why" and the scores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concept_challenges', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('level');
            $table->string('domain');
            $table->string('topic');
            $table->string('type');
            $table->unsignedTinyInteger('difficulty');
            $table->text('statement');
            // Key points, explanation and the "why" question with its expected answer. Never sent to the page before I answer.
            $table->jsonb('answer_key');
            $table->string('status');
            $table->text('rejection_reason')->nullable();
            $table->string('generated_by');
            $table->string('validated_by')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['track', 'level', 'status']);
        });

        Schema::create('concept_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('concept_challenge_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('answer');
            $table->text('why_answer')->nullable();
            $table->string('status');
            $table->jsonb('covered_key_points')->nullable();
            $table->jsonb('wrong_statements')->nullable();
            $table->string('why_verdict')->nullable();
            $table->decimal('answer_score', 4, 1)->nullable();
            $table->decimal('why_score', 4, 1)->nullable();
            $table->decimal('final_score', 4, 1)->nullable();
            $table->boolean('passed')->nullable();
            $table->text('feedback')->nullable();
            $table->string('evaluated_by')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->text('evaluation_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concept_answers');
        Schema::dropIfExists('concept_challenges');
    }
};
