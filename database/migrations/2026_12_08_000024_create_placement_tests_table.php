<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 8 (spec 4.4 and 9.2): the placement and its questions. Only the technical list of the resume is kept (never the resume itself).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placement_tests', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('status');
            // Technical list only: technologies with years, declared level and kind of work. No personal data.
            $table->jsonb('technologies')->nullable();
            $table->string('declared_level')->nullable();
            $table->jsonb('roles')->nullable();
            // The round being asked: its number, level and size (the first has 5 questions, the follow-ups fewer).
            $table->unsignedTinyInteger('current_round')->default(1);
            $table->string('current_level')->nullable();
            $table->unsignedTinyInteger('current_round_size')->nullable();
            // The result: where I start, why, strengths and weaknesses.
            $table->string('starting_level')->nullable();
            $table->unsignedTinyInteger('starting_difficulty')->nullable();
            $table->jsonb('strengths')->nullable();
            $table->jsonb('weaknesses')->nullable();
            $table->text('reason')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('placement_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('placement_test_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('round');
            $table->unsignedTinyInteger('position');
            // reading, dev_1, dev_2 or dev_3.
            $table->string('level');
            $table->string('domain');
            // resume (about a declared technology) or fundamentals (asked to everyone).
            $table->string('origin');
            // code_review, why, scenario or code_reading.
            $table->string('format');
            $table->text('statement');
            $table->text('code')->nullable();
            // Hidden until the round is evaluated.
            $table->text('answer_key');
            $table->text('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->text('feedback')->nullable();
            $table->string('evaluated_by')->nullable();
            $table->timestamps();
            $table->unique(['placement_test_id', 'round', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placement_questions');
        Schema::dropIfExists('placement_tests');
    }
};
