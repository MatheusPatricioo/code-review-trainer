<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 12: the scaffolding written with the exercise (kept to reuse) and the format it was shown in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            // The solution in blocks, in order, without "<?php"; false blocks: [{code, replaces}].
            $table->jsonb('parsons_blocks')->nullable();
            $table->jsonb('parsons_distractors')->nullable();
            $table->text('hint')->nullable();
            // Decided when the exercise opens (App\Enums\ExerciseFormat), with the reason when it changed.
            $table->string('format')->nullable();
            $table->string('format_reason')->nullable();
            // 0 to 3: hint, blocks, answer key.
            $table->unsignedTinyInteger('help_step')->default(0);
            $table->unsignedInteger('help_xp_spent')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table): void {
            $table->dropColumn(['parsons_blocks', 'parsons_distractors', 'hint', 'format', 'format_reason', 'help_step', 'help_xp_spent']);
        });
    }
};
