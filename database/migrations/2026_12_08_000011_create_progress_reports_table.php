<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 6 (spec 8.2 and 9.2): weekly and monthly reports, with the numbers calculated in PHP and the analysis written by the LLM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_reports', function (Blueprint $table): void {
            $table->id();
            $table->string('period');
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->jsonb('numbers');
            // Written in the queue after the numbers; null while it is being written or when writing failed.
            $table->jsonb('analysis')->nullable();
            $table->text('analysis_error')->nullable();
            $table->string('written_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_reports');
    }
};
