<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 9: each track has its own titles, so the last title I saw is kept per track (the "new title" animation would
 * fire when switching tracks otherwise).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table): void {
            // Track => rank of the last title I saw, e.g. {"main": 3}.
            $table->jsonb('last_seen_title_ranks')->default('{}');
        });

        DB::table('user_profiles')->whereNotNull('last_seen_title_rank')->get()->each(
            fn (object $profile) => DB::table('user_profiles')->where('id', $profile->id)
                ->update(['last_seen_title_ranks' => json_encode(['main' => (int) $profile->last_seen_title_rank])]),
        );

        Schema::table('user_profiles', function (Blueprint $table): void {
            $table->dropColumn('last_seen_title_rank');
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table): void {
            $table->unsignedTinyInteger('last_seen_title_rank')->nullable();
            $table->dropColumn('last_seen_title_ranks');
        });
    }
};
