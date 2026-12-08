<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 6 (spec 8.9 and 9.2): audits of the review evaluation and of the answer keys, by the independent validator or a human.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_audits', function (Blueprint $table): void {
            $table->id();
            $table->string('kind')->index();
            // Null on an answer key audit.
            $table->foreignId('review_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('pull_request_id')->constrained()->cascadeOnDelete();
            // "provider/model" of the validator, or "human".
            $table->string('auditor');
            // Review audits only.
            $table->decimal('score', 4, 1)->nullable();
            $table->boolean('passed')->nullable();
            $table->boolean('agreed');
            $table->jsonb('divergences');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_audits');
    }
};
