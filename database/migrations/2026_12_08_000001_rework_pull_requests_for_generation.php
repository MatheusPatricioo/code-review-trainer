<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 2: a pull request has several files (before and after), a diff built in PHP,
 * a track, level and difficulty, and is validated in a job (status).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->dropColumn(['file_path', 'code']);
        });

        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->string('language')->default('php')->after('id');
            $table->string('track')->default('main')->after('language');
            $table->string('level')->after('track');
            $table->unsignedTinyInteger('difficulty')->after('topic');
            // Each file: path, status, before, after.
            $table->jsonb('files')->after('description');
            $table->text('diff')->after('files');
            $table->string('status')->index()->after('answer_key');
            $table->text('rejection_reason')->nullable()->after('status');
            $table->timestamp('validated_at')->nullable()->after('rejection_reason');
            $table->string('validated_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->dropColumn(['language', 'track', 'level', 'difficulty', 'files', 'diff', 'status', 'rejection_reason', 'validated_at']);
            $table->string('file_path')->default('');
            $table->text('code')->default('');
        });
    }
};
