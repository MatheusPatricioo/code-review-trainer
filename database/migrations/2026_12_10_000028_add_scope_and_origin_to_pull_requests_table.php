<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 10: a pull request may change the training codebase, and its problem may come from a real bug. The pull
 * requests already generated are isolated and generated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->string('scope')->default('isolated');
            // Training codebase modules involved, e.g. ["Orders", "Payments"].
            $table->jsonb('modules')->default('[]');
            $table->string('origin')->default('generated');
            // The foreign key comes with the real_bug_sources table (step 6).
            $table->unsignedBigInteger('real_bug_source_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->dropColumn(['scope', 'modules', 'origin', 'real_bug_source_id']);
        });
    }
};
