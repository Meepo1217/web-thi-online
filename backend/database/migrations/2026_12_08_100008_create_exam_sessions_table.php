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
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('room', 100)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('session_type', 20)->default('official');
            $table->string('visibility', 20)->default('public');
            $table->string('access_code', 50)->nullable()->index();
            $table->unsignedInteger('duration')->nullable();
            $table->boolean('is_unlimited_time')->default(false);
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->unsignedInteger('max_attempts')->default(1);
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_answers')->default(true);
            $table->boolean('full_screen_lock')->default(true);
            $table->boolean('block_tab_switch')->default(true);
            $table->unsignedInteger('max_violations')->default(3);
            $table->boolean('auto_submit_on_violation')->default(true);
            $table->string('score_publish_rule', 30)->default('after_session');
            $table->boolean('allow_review_questions')->default(true);
            $table->boolean('allow_review_solutions')->default(true);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();

            $table->index(['exam_id', 'status']);
            $table->index(['start_time', 'end_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
