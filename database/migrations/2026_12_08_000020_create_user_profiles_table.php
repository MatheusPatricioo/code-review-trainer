<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 8 (spec 8.6, 8.7 and 9.2): display name, avatar and visual theme. A single record, like the settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('display_name');
            // Path on the local (private) disk; served by the profile controller.
            $table->string('avatar_path')->nullable();
            // neutral or rpg.
            $table->string('theme');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
