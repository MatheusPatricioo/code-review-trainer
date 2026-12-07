<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pull_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('verdict');
            // Each comment with its result: line, body, result, issue_index, feedback.
            $table->jsonb('comments');
            $table->unsignedSmallInteger('issues_total');
            $table->unsignedSmallInteger('issues_found');
            $table->unsignedSmallInteger('false_positives');
            $table->boolean('verdict_correct');
            $table->decimal('score', 3, 1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
