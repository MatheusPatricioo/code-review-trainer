<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 4: the reading exercise gets a type, a question, the right answer from the run and the trace;
 * my answer moves to reading_attempts (spec, section 9.2). The MVP exercises (test data) are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reading_exercises');

        Schema::create('reading_exercises', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->index();
            $table->string('construct')->index();
            // The stage of config/reading.php (size and constructs) and the real size of the code.
            $table->unsignedTinyInteger('stage');
            $table->unsignedSmallInteger('line_count');
            $table->string('function_name');
            $table->text('code');
            $table->text('call_expression')->nullable();
            $table->text('question');
            // What the question points at: variable, line, run, candidate lines...
            $table->jsonb('question_details')->nullable();
            // Hidden until I answer. Execution types: the value from the run. Explanation types: the checked description.
            $table->text('expected_answer')->nullable();
            $table->text('expected_json')->nullable();
            $table->text('reference_description')->nullable();
            $table->jsonb('execution_trace')->nullable();
            // Explanation types: real outputs of a few calls, given to the validator and to the correction.
            $table->jsonb('sample_runs')->nullable();
            $table->string('status')->index();
            $table->text('rejection_reason')->nullable();
            $table->string('generated_by');
            $table->string('validated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('reading_attempts', function (Blueprint $table): void {
            $table->id();
            // One attempt per exercise: a new exercise is generated for the next try.
            $table->foreignId('reading_exercise_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('answer');
            $table->boolean('is_correct')->nullable();
            // Explanations only, from 0 to 10.
            $table->decimal('score', 3, 1)->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_warm_up')->default(false)->index();
            $table->string('status')->index();
            $table->string('evaluated_by')->nullable();
            $table->text('evaluation_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_attempts');
        Schema::dropIfExists('reading_exercises');

        Schema::create('reading_exercises', function (Blueprint $table): void {
            $table->id();
            $table->string('construct');
            $table->text('function_code');
            $table->text('call_expression');
            $table->text('expected_export');
            $table->text('expected_json');
            $table->string('generated_by');
            $table->text('user_answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });
    }
};
