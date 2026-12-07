<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pull_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('domain');
            $table->string('title');
            $table->text('description');
            $table->string('file_path');
            $table->text('code');
            $table->boolean('has_issues');
            // Never sent to the page before the review is submitted.
            $table->jsonb('answer_key');
            $table->string('generated_by');
            $table->string('validated_by');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pull_requests');
    }
};
