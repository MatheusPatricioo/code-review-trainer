<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 4: when I click "Ir para o Dev 1" with the criteria met, the passage and the numbers of that moment
 * are kept here. Feature 7 (levels, exam, level changes) takes it over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_level_passages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('attempts_count');
            $table->decimal('recent_accuracy', 4, 3);
            $table->jsonb('construct_accuracies');
            $table->decimal('explanation_average', 3, 1)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_level_passages');
    }
};
