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
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 100)->nullable()->unique()->after('id');
            }

            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('student')->index()->after('password');
            }

            if (! Schema::hasColumn('users', 'student_code')) {
                $table->string('student_code', 50)->nullable()->unique()->after('role');
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('student_code');
            }

            if (! Schema::hasColumn('users', 'class_room')) {
                $table->string('class_room', 100)->nullable()->after('phone');
            }

            if (! Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar', 255)->nullable()->after('class_room');
            }

            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('avatar');
            }

            if (! Schema::hasColumn('users', 'status')) {
                $table->string('status', 20)->default('active')->index()->after('gender');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('users', 'username') ? 'username' : null,
                Schema::hasColumn('users', 'role') ? 'role' : null,
                Schema::hasColumn('users', 'student_code') ? 'student_code' : null,
                Schema::hasColumn('users', 'phone') ? 'phone' : null,
                Schema::hasColumn('users', 'class_room') ? 'class_room' : null,
                Schema::hasColumn('users', 'avatar') ? 'avatar' : null,
                Schema::hasColumn('users', 'gender') ? 'gender' : null,
                Schema::hasColumn('users', 'status') ? 'status' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
