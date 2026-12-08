<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 7 (spec 4.3 and 9.2): one record for personal use with the active track, the mode,
 * the current level of each track, the difficulty inside the level and the focus domains.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('track');
            $table->string('mode');
            // Track => current level, e.g. {"main": "dev_1"}.
            $table->jsonb('levels');
            $table->unsignedTinyInteger('difficulty');
            // Empty: every domain.
            $table->jsonb('focus_domains');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_settings');
    }
};
