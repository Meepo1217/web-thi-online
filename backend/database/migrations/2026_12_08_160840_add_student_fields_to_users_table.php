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
        $missingRole = ! Schema::hasColumn('users', 'role');
        $missingStudentCode = ! Schema::hasColumn('users', 'student_code');
        $missingPhone = ! Schema::hasColumn('users', 'phone');
        $missingAvatar = ! Schema::hasColumn('users', 'avatar');
        $missingGender = ! Schema::hasColumn('users', 'gender');
        $missingStatus = ! Schema::hasColumn('users', 'status');

        if (! $missingRole && ! $missingStudentCode && ! $missingPhone && ! $missingAvatar && ! $missingGender && ! $missingStatus) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use (
            $missingRole,
            $missingStudentCode,
            $missingPhone,
            $missingAvatar,
            $missingGender,
            $missingStatus,
        ): void {
            if ($missingRole) {
                $table->string('role', 20)->default('student')->index();
            }

            if ($missingStudentCode) {
                $table->string('student_code', 50)->nullable()->unique();
            }

            if ($missingPhone) {
                $table->string('phone', 20)->nullable();
            }

            if ($missingAvatar) {
                $table->string('avatar', 255)->nullable();
            }

            if ($missingGender) {
                $table->string('gender', 20)->nullable();
            }

            if ($missingStatus) {
                $table->string('status', 20)->default('active')->index();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columnsToDrop = [];

        foreach (['role', 'student_code', 'phone', 'avatar', 'gender', 'status'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columnsToDrop): void {
            if (in_array('role', $columnsToDrop, true)) {
                $table->dropIndex(['role']);
            }

            if (in_array('student_code', $columnsToDrop, true)) {
                $table->dropUnique(['student_code']);
            }

            if (in_array('status', $columnsToDrop, true)) {
                $table->dropIndex(['status']);
            }

            $table->dropColumn($columnsToDrop);
        });
    }
};
