<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_exercises', function (Blueprint $table): void {
            $table->id();
            $table->string('construct');
            $table->text('function_code');
            $table->text('call_expression');
            // The right answer, produced by running the code (never by the LLM).
            $table->text('expected_export');
            $table->text('expected_json');
            $table->string('generated_by');
            $table->text('user_answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_exercises');
    }
};
