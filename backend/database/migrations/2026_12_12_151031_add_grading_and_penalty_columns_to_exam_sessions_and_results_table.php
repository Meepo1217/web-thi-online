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
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->string('late_submit_policy', 30)
                ->default('auto_submit')
                ->after('auto_submit_on_violation');
            $table->string('violation_penalty_mode', 30)
                ->default('proportional')
                ->after('late_submit_policy');
        });

        Schema::table('exam_results', function (Blueprint $table) {
            $table->decimal('raw_score', 6, 2)
                ->nullable()
                ->after('attempt_number');
            $table->decimal('penalty_percent', 5, 2)
                ->default(0.00)
                ->after('raw_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropColumn(['late_submit_policy', 'violation_penalty_mode']);
        });

        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropColumn(['raw_score', 'penalty_percent']);
        });
    }
};
