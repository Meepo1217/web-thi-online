<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table): void {
            if (! Schema::hasColumn('exams', 'name')) {
                $table->string('name')->nullable();
            }

            if (! Schema::hasColumn('exams', 'subject_name')) {
                $table->string('subject_name')->nullable();
            }

            if (! Schema::hasColumn('exams', 'duration_minutes')) {
                $table->unsignedSmallInteger('duration_minutes')->nullable();
            }

            if (! Schema::hasColumn('exams', 'question_count')) {
                $table->unsignedSmallInteger('question_count')->nullable();
            }

            if (! Schema::hasColumn('exams', 'privacy')) {
                $table->string('privacy', 20)->default('private');
            }

            if (! Schema::hasColumn('exams', 'password_enabled')) {
                $table->boolean('password_enabled')->default(false);
            }

            if (! Schema::hasColumn('exams', 'password')) {
                $table->text('password')->nullable();
            }

            if (! Schema::hasColumn('exams', 'settings')) {
                $table->json('settings')->nullable();
            }

            if (! Schema::hasColumn('exams', 'question_items')) {
                $table->json('question_items')->nullable();
            }

            if (! Schema::hasColumn('exams', 'starts_at')) {
                $table->dateTime('starts_at')->nullable();
            }

            if (! Schema::hasColumn('exams', 'ends_at')) {
                $table->dateTime('ends_at')->nullable();
            }
        });

        if (Schema::hasColumn('exams', 'title')) {
            DB::table('exams')
                ->whereNull('name')
                ->update(['name' => DB::raw('title')]);
        }

        if (Schema::hasColumn('exams', 'duration')) {
            DB::table('exams')
                ->whereNull('duration_minutes')
                ->update(['duration_minutes' => DB::raw('duration')]);
        }

        if (Schema::hasColumn('exams', 'total_questions')) {
            DB::table('exams')
                ->whereNull('question_count')
                ->update(['question_count' => DB::raw('total_questions')]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep normalized values and existing exam data intact on rollback.
    }
};
