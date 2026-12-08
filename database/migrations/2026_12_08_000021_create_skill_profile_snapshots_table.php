<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 8 (spec 8.6 and 9.2): a picture of the skill profile after each relevant change, for the radar layers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_profile_snapshots', function (Blueprint $table): void {
            $table->id();
            // placement, regular or level_exam.
            $table->string('origin');
            // Value of each of the 8 areas (0 to 100, or null without results).
            $table->jsonb('values');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_profile_snapshots');
    }
};
