<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The reading level exam (spec 4.0 and 8.3; feature 7 decisions): reading exercises answered by running the code,
 * split into the core and the adaptive part.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_exam_attempts', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->boolean('early')->default(false);
            $table->float('total_accuracy')->nullable();
            $table->float('adaptive_accuracy')->nullable();
            $table->jsonb('failed_constructs')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reading_exam_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reading_exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('part');
            $table->unsignedSmallInteger('position');
            $table->string('construct');
            // The type and stage asked for when the exercise has to be generated.
            $table->string('type');
            $table->unsignedTinyInteger('stage');
            $table->foreignId('reading_exercise_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('generation_requested_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_exam_items');
        Schema::dropIfExists('reading_exam_attempts');
    }
};
