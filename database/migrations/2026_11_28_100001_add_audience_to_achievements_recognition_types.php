<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who each recognition type is for (#45): `directors`, `players` or `both` (RecognitionAudience).
 * Types that already exist take the default and stay for both; each site adjusts them in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievements_recognition_types', function (Blueprint $table): void {
            $table->string('audience', 16)->default('both');
        });
    }

    public function down(): void
    {
        Schema::table('achievements_recognition_types', function (Blueprint $table): void {
            $table->dropColumn('audience');
        });
    }
};
