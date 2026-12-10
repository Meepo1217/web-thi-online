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
        if (Schema::hasTable('exam_result_questions')) {
            return;
        }

        Schema::create('exam_result_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_result_id')->constrained('exam_results')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(1.00);
            $table->integer('order')->default(0);
            $table->json('shuffled_answer_ids')->nullable();
            $table->timestamps();

            $table->unique(['exam_result_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_result_questions');
    }
};
