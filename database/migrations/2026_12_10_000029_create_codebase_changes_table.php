<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 10: each approved correct pull request applied to the training codebase (spec 9.2, CodebaseChange).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codebase_changes', function (Blueprint $table): void {
            $table->id();
            // Unique: a pull request is applied at most once.
            $table->foreignId('pull_request_id')->unique()->constrained()->cascadeOnDelete();
            // Paths of the files changed, added or removed.
            $table->jsonb('files');
            $table->timestamp('applied_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codebase_changes');
    }
};
