<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\NotificationBroadcast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_keep_recipient_columns_and_link_to_broadcasts(): void
    {
        $this->assertSame([
            'id',
            'user_id',
            'type',
            'title',
            'content',
            'is_read',
            'created_at',
            'broadcast_id',
        ], Schema::getColumnListing('notifications'));
        $this->assertSame([
            'id',
            'target',
            'type',
            'title',
            'content',
            'created_at',
        ], Schema::getColumnListing('notification_broadcasts'));
    }

    public function test_broadcast_creates_one_management_item_and_one_unread_notification_per_active_target_user(): void
    {
        $teacherA = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $teacherB = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        User::factory()->create(['role' => 'student', 'status' => 'active']);
        User::factory()->create(['role' => 'teacher', 'status' => 'banned']);

        $this->postJson('/api/admin/notifications', [
            'title' => 'Lịch bảo trì hệ thống',
            'category' => 'Bảo trì hệ thống',
            'target' => 'Giảng viên',
            'content' => 'Hệ thống sẽ tạm dừng.',
        ])
            ->assertCreated()
            ->assertJsonPath('affected', 2);

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $teacherA->id,
            'type' => 'emergency',
            'title' => 'Lịch bảo trì hệ thống',
            'content' => 'Hệ thống sẽ tạm dừng.',
            'is_read' => false,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $teacherB->id,
            'type' => 'emergency',
            'is_read' => false,
        ]);

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.target', 'Giảng viên')
            ->assertJsonPath('data.0.recipient_count', 2)
            ->assertJsonPath('kpi.total', 1);

        $createdAt = Notification::query()->value('created_at');
        $this->assertIsFloat($createdAt);
    }

    public function test_candidate_broadcast_includes_candidate_roles_and_excludes_other_roles(): void
    {
        $candidate = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $legacyCandidate = User::factory()->create(['role' => 'Thí sinh', 'status' => 'active']);
        User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        User::factory()->create(['role' => 'student', 'status' => 'banned']);

        $this->postJson('/api/admin/notifications', [
            'title' => 'Thông báo dành cho thí sinh',
            'category' => 'Hướng dẫn kỹ thuật',
            'target' => 'Thí sinh',
            'content' => 'Nội dung gửi tới thí sinh.',
        ])
            ->assertCreated()
            ->assertJsonPath('affected', 2);

        $this->assertDatabaseHas('notifications', ['user_id' => $candidate->id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $legacyCandidate->id]);
        $this->assertDatabaseCount('notifications', 2);

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.target', 'Thí sinh');
    }

    public function test_listing_filters_broadcasts_and_returns_campaign_level_kpis(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $this->createBroadcastForUser($student, [
            'title' => 'Lịch thi giữa kỳ',
            'type' => 'session',
            'created_at' => now()->subDays(2)->getTimestamp(),
        ]);
        $this->createBroadcastForUser($student, [
            'title' => 'Thông báo khẩn cấp',
            'type' => 'emergency',
            'created_at' => now()->getTimestamp(),
        ]);
        $this->createBroadcastForUser($teacher, [
            'title' => 'Hướng dẫn hệ thống',
            'type' => 'guide',
            'is_read' => true,
            'created_at' => now()->subDays(40)->getTimestamp(),
        ]);

        $this->getJson('/api/admin/notifications?search=lịch&type=session&target=student&is_read=0&time=7d&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Lịch thi giữa kỳ')
            ->assertJsonPath('data.0.target', 'Thí sinh')
            ->assertJsonPath('data.0.is_read', false)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('kpi.total', 3)
            ->assertJsonPath('kpi.unread', 2)
            ->assertJsonPath('kpi.read', 1)
            ->assertJsonPath('kpi.emergency', 1);
    }

    public function test_candidate_filter_includes_legacy_candidate_role_values(): void
    {
        $candidate = User::factory()->create(['role' => 'Thí sinh', 'status' => 'active']);
        $this->createBroadcastForUser($candidate);

        $this->getJson('/api/admin/notifications?target=student')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.target', 'Thí sinh');
    }

    public function test_admin_can_show_update_and_delete_a_broadcast_and_its_recipients(): void
    {
        $user = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $broadcast = $this->createBroadcastForUser($user, [
            'title' => 'Thông báo cũ',
            'content' => 'Nội dung cũ.',
        ]);
        $notification = $broadcast->notifications()->firstOrFail();

        $showResponse = $this->getJson("/api/admin/notifications/{$broadcast->id}");

        $showResponse
            ->assertOk()
            ->assertJsonPath('data.id', $broadcast->id)
            ->assertJsonPath('data.target', 'Thí sinh')
            ->assertJsonPath('data.recipient_count', 1);
        $this->assertEqualsWithDelta(
            (float) $broadcast->created_at,
            $showResponse->json('data.created_at'),
            0.001
        );

        $this->putJson("/api/admin/notifications/{$broadcast->id}", [
            'title' => 'Thông báo mới',
            'content' => 'Nội dung đã cập nhật.',
            'type' => 'rules',
            'is_read' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Thông báo mới')
            ->assertJsonPath('data.content', 'Nội dung đã cập nhật.')
            ->assertJsonPath('data.is_read', true);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'type' => 'rules',
            'title' => 'Thông báo mới',
            'content' => 'Nội dung đã cập nhật.',
            'is_read' => true,
        ]);

        $this->deleteJson("/api/admin/notifications/{$broadcast->id}")
            ->assertOk();

        $this->assertDatabaseMissing('notification_broadcasts', ['id' => $broadcast->id]);
        $this->assertDatabaseMissing('notifications', ['broadcast_id' => $broadcast->id]);
    }

    public function test_status_endpoint_changes_read_state_for_every_recipient(): void
    {
        $userA = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $userB = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $broadcast = NotificationBroadcast::factory()->create();
        Notification::factory()->create([
            'user_id' => $userA->id,
            'broadcast_id' => $broadcast->id,
        ]);
        Notification::factory()->create([
            'user_id' => $userB->id,
            'broadcast_id' => $broadcast->id,
        ]);

        $this->patchJson("/api/admin/notifications/{$broadcast->id}/status")
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('data.status', 'read');

        $this->patchJson("/api/admin/notifications/{$broadcast->id}/status", [
            'is_read' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_read', false)
            ->assertJsonPath('data.status', 'unread');

        $this->assertSame(
            2,
            Notification::query()
                ->where('broadcast_id', $broadcast->id)
                ->where('is_read', false)
                ->count()
        );
    }

    public function test_bulk_read_and_delete_actions_only_change_selected_broadcasts(): void
    {
        $users = User::factory()->count(3)->create(['role' => 'student', 'status' => 'active']);
        $broadcasts = $users->map(fn (User $user): NotificationBroadcast => $this->createBroadcastForUser($user));
        $selectedIds = $broadcasts->take(2)->modelKeys();

        $this->postJson('/api/admin/notifications/bulk', [
            'ids' => $selectedIds,
            'action' => 'read',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertSame(
            2,
            Notification::query()
                ->whereIn('broadcast_id', $selectedIds)
                ->where('is_read', true)
                ->count()
        );
        $this->assertDatabaseHas('notifications', [
            'broadcast_id' => $broadcasts->last()->id,
            'is_read' => false,
        ]);

        $this->postJson('/api/admin/notifications/bulk', [
            'ids' => $selectedIds,
            'action' => 'delete',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        foreach ($selectedIds as $id) {
            $this->assertDatabaseMissing('notification_broadcasts', ['id' => $id]);
            $this->assertDatabaseMissing('notifications', ['broadcast_id' => $id]);
        }

        $this->assertDatabaseHas('notification_broadcasts', ['id' => $broadcasts->last()->id]);
    }

    public function test_empty_payload_returns_validation_errors_without_creating_notifications(): void
    {
        $this->postJson('/api/admin/notifications', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'content', 'target']);

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('notification_broadcasts', 0);
    }

    public function test_unsupported_target_is_rejected_without_creating_notifications(): void
    {
        $this->postJson('/api/admin/notifications', [
            'title' => 'Thông báo',
            'type' => 'notice',
            'content' => 'Nội dung.',
            'target' => 'Sinh viên & Thí sinh',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['target']);

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('notification_broadcasts', 0);
    }

    public function test_notifications_are_deleted_when_their_user_is_deleted(): void
    {
        $user = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $broadcast = $this->createBroadcastForUser($user);

        $user->delete();

        $this->assertDatabaseMissing('notifications', ['broadcast_id' => $broadcast->id]);
        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('kpi.total', 0);
    }

    public function test_header_bell_lists_notifications_counts_unread_and_marks_as_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $otherUser = User::factory()->create(['role' => 'student', 'status' => 'active']);

        $this->createBroadcastForUser($admin, ['title' => 'Thông báo 1', 'is_read' => false, 'created_at' => 1700000100]);
        $this->createBroadcastForUser($admin, ['title' => 'Thông báo 2', 'is_read' => false, 'created_at' => 1700000200]);
        $this->createBroadcastForUser($admin, ['title' => 'Thông báo đã đọc', 'is_read' => true, 'created_at' => 1700000050]);
        $this->createBroadcastForUser($otherUser, ['title' => 'Thông báo của sinh viên', 'is_read' => false, 'created_at' => 1700000300]);

        $indexResponse = $this->getJson("/api/notifications?user_id={$admin->id}&limit=10");
        $indexResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('data.0.title', 'Thông báo 2');

        $firstUnreadId = $indexResponse->json('data.0.id');

        $this->patchJson("/api/notifications/{$firstUnreadId}/read", ['user_id' => $admin->id])
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('unread_count', 1);

        $this->patchJson('/api/notifications/read-all', ['user_id' => $admin->id])
            ->assertOk()
            ->assertJsonPath('affected', 1)
            ->assertJsonPath('unread_count', 0);
    }

    /**
     * Create one broadcast and its recipient notification for a test.
     *
     * @param  array{target?: string, type?: string, title?: string, content?: string, created_at?: float|int, is_read?: bool}  $attributes
     */
    private function createBroadcastForUser(User $user, array $attributes = []): NotificationBroadcast
    {
        $target = in_array($user->role, ['teacher', 'Giảng viên'], true) ? 'Giảng viên' : 'Thí sinh';
        $broadcast = NotificationBroadcast::factory()->create([
            'target' => $attributes['target'] ?? $target,
            'type' => $attributes['type'] ?? 'guide',
            'title' => $attributes['title'] ?? fake()->sentence(),
            'content' => $attributes['content'] ?? fake()->paragraph(),
            'created_at' => $attributes['created_at'] ?? (float) now()->getTimestamp(),
        ]);

        Notification::factory()->create([
            'user_id' => $user->id,
            'broadcast_id' => $broadcast->id,
            'type' => $broadcast->type,
            'title' => $broadcast->title,
            'content' => $broadcast->content,
            'is_read' => $attributes['is_read'] ?? false,
            'created_at' => $broadcast->created_at,
        ]);

        return $broadcast;
    }
}
