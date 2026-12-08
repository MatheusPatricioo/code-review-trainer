<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adaptive difficulty (spec, section 4.3): passes in a row (positive) or failures in a row (negative) since the last change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            $table->smallInteger('difficulty_streak')->default(0)->after('difficulty');
        });
    }

    public function down(): void
    {
        Schema::table('training_settings', function (Blueprint $table): void {
            $table->dropColumn('difficulty_streak');
        });
    }
};
