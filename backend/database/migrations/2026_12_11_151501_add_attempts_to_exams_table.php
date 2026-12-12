<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('exams', 'attempts')) {
            Schema::table('exams', function (Blueprint $table): void {
                $table->unsignedInteger('attempts')->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep accumulated attempt counts intact if this compatibility migration is rolled back.
    }
};
