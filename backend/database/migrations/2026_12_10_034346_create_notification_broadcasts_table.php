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
        Schema::create('notification_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('target');
            $table->string('type');
            $table->string('title');
            $table->text('content');
            $table->double('created_at');

            $table->index(['target', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->foreignId('broadcast_id')
                ->nullable()
                ->constrained('notification_broadcasts')
                ->cascadeOnDelete();
            $table->index(['broadcast_id', 'is_read']);
        });

        $createdAtValues = DB::table('notifications')
            ->distinct()
            ->orderBy('created_at')
            ->pluck('created_at');

        foreach ($createdAtValues as $createdAt) {
            $rows = DB::table('notifications')
                ->where('created_at', $createdAt)
                ->orderBy('id')
                ->get(['id', 'user_id', 'type', 'title', 'content']);

            foreach ($rows->groupBy(
                static fn (object $row): string => hash('sha256', serialize([
                    $row->type,
                    $row->title,
                    $row->content,
                ]))
            ) as $group) {
                $first = $group->first();
                $userIds = $group->pluck('user_id')->all();
                $roles = DB::table('users')
                    ->whereIn('id', $userIds)
                    ->distinct()
                    ->pluck('role')
                    ->all();

                $target = $this->inferTarget($roles);
                $broadcastId = DB::table('notification_broadcasts')->insertGetId([
                    'target' => $target,
                    'type' => $first->type,
                    'title' => $first->title,
                    'content' => $first->content,
                    'created_at' => $createdAt,
                ]);

                DB::table('notifications')
                    ->whereIn('id', $group->pluck('id'))
                    ->update(['broadcast_id' => $broadcastId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropForeign(['broadcast_id']);
            $table->dropIndex(['broadcast_id', 'is_read']);
            $table->dropColumn('broadcast_id');
        });

        Schema::dropIfExists('notification_broadcasts');
    }

    /**
     * Infer the closest supported target for notifications created before broadcasts were tracked.
     *
     * @param  array<int, string>  $roles
     */
    private function inferTarget(array $roles): string
    {
        $candidateRoles = ['student', 'Thí sinh', 'Sinh viên'];
        $teacherRoles = ['teacher', 'Giảng viên'];

        if ($roles !== [] && count(array_diff($roles, $candidateRoles)) === 0) {
            return 'Thí sinh';
        }

        if ($roles !== [] && count(array_diff($roles, $teacherRoles)) === 0) {
            return 'Giảng viên';
        }

        return 'Toàn bộ người dùng';
    }
};
