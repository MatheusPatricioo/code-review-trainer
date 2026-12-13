<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 3.2.1: with the Git mode on, I answer a code exercise with a pull request in the training repository.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            // The base branch with the exercise code; null while it is answered in the editor of the app.
            $table->string('git_branch')->nullable();
        });

        Schema::create('author_submissions', function (Blueprint $table): void {
            $table->id();
            // One per exercise: sending again after a new commit replaces it.
            $table->foreignId('exercise_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('branch');
            // message, changed_lines, changed_files and, after the evaluation, describes_change.
            $table->jsonb('commits');
            $table->string('pull_request_url');
            $table->text('pull_request_title');
            $table->text('pull_request_description');
            $table->string('status')->index();
            $table->float('branch_score')->nullable();
            $table->float('commits_score')->nullable();
            $table->float('pull_request_score')->nullable();
            $table->text('feedback')->nullable();
            $table->string('evaluated_by')->nullable();
            $table->text('evaluation_error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_submissions');

        Schema::table('exercises', function (Blueprint $table): void {
            $table->dropColumn('git_branch');
        });
    }
};
