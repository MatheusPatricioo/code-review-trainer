<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 10: public fixes I picked, whose bug pattern is recreated in the training codebase (spec 5.6, 9.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('real_bug_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('url')->unique();
            $table->string('project');
            $table->string('license');
            // The fix as read (advisory, issue, patch or pasted text): the audit compares the answer key with it.
            $table->text('content');
            $table->text('pattern_summary');
            $table->string('domain');
            $table->string('topic');
            $table->unsignedInteger('times_used')->default(0);
            $table->timestamps();
            $table->index(['domain', 'topic']);
        });

        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->foreign('real_bug_source_id')->references('id')->on('real_bug_sources')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->dropForeign(['real_bug_source_id']);
        });
        Schema::dropIfExists('real_bug_sources');
    }
};
