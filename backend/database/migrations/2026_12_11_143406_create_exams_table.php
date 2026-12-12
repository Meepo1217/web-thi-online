<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exams')) {
            Schema::create('exams', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 180);
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->string('subject_name')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(90);
                $table->unsignedSmallInteger('question_count')->default(40);
                $table->unsignedInteger('attempts')->default(0);
                $table->string('status', 20)->default('upcoming');
                $table->string('privacy', 20)->default('private');
                $table->boolean('password_enabled')->default(false);
                $table->text('password')->nullable();
                $table->json('settings')->nullable();
                $table->json('question_items')->nullable();
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->timestamps();

                $table->index(['subject_id', 'status']);
                $table->index(['status', 'starts_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
