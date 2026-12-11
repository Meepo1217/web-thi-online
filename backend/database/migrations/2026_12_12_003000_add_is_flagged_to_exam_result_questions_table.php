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
        if (! Schema::hasTable('exam_result_questions')) {
            return;
        }

        if (! Schema::hasColumn('exam_result_questions', 'is_flagged')) {
            Schema::table('exam_result_questions', function (Blueprint $table): void {
                $table->boolean('is_flagged')->default(false)->after('shuffled_answer_ids');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('exam_result_questions') && Schema::hasColumn('exam_result_questions', 'is_flagged')) {
            Schema::table('exam_result_questions', function (Blueprint $table): void {
                $table->dropColumn('is_flagged');
            });
        }
    }
};
