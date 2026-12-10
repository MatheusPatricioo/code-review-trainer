<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            $table->boolean('git_enabled')->default(false);
            // Null: the value of .env (config/git.php).
            $table->string('git_provider')->nullable();
            $table->string('git_repository')->nullable();
        });

        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->string('git_provider')->nullable();
            $table->unsignedInteger('git_number')->nullable();
            $table->string('git_url')->nullable();
            // When the pull request was opened in the training repository: the review time starts there.
            $table->timestamp('git_published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pull_requests', function (Blueprint $table): void {
            $table->dropColumn(['git_provider', 'git_number', 'git_url', 'git_published_at']);
        });

        Schema::table('training_settings', function (Blueprint $table): void {
            $table->dropColumn(['git_enabled', 'git_provider', 'git_repository']);
        });
    }
};
