<?php

namespace Tests\Unit\Shared\Services;

use App\Models\Notification;
use App\Models\NotificationBroadcast;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    public function test_update_notification_updates_broadcast_and_recipient_read_state(): void
    {
        $broadcast = new NotificationBroadcast;
        $broadcast->forceFill(['id' => 10]);
        $updatedBroadcast = new NotificationBroadcast;
        $updatedBroadcast->forceFill(['id' => 10]);

        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('updateBroadcast')
            ->once()
            ->with(10, ['title' => 'Thông báo mới', 'is_read' => true])
            ->andReturn($broadcast);
        $repository->shouldReceive('bulkUpdateReadState')->once()->with([10], true)->andReturn(1);
        $repository->shouldReceive('findBroadcast')->once()->with(10)->andReturn($updatedBroadcast);

        $result = (new NotificationService($repository))->updateNotification(10, [
            'title' => 'Thông báo mới',
            'is_read' => true,
        ]);

        $this->assertSame($updatedBroadcast, $result);
    }

    public function test_bulk_actions_delegate_to_the_matching_repository_operation(): void
    {
        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('bulkUpdateReadState')->once()->with([1, 2], true)->andReturn(2);
        $repository->shouldReceive('bulkUpdateReadState')->once()->with([1, 2], false)->andReturn(2);
        $repository->shouldReceive('bulkDelete')->once()->with([1, 2])->andReturn(2);

        $service = new NotificationService($repository);

        $this->assertSame(2, $service->bulkAction([1, 2], 'read'));
        $this->assertSame(2, $service->bulkAction([1, 2], 'unread'));
        $this->assertSame(2, $service->bulkAction([1, 2], 'delete'));
    }

    public function test_toggle_read_state_toggles_from_unread_to_read(): void
    {
        $broadcast = new NotificationBroadcast;
        $broadcast->forceFill([
            'id' => 10,
            'notifications_count' => 2,
            'unread_notifications_count' => 1,
        ]);
        $updatedBroadcast = new NotificationBroadcast;
        $updatedBroadcast->forceFill(['id' => 10, 'unread_notifications_count' => 0]);

        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('findBroadcast')->once()->with(10)->andReturn($broadcast);
        $repository->shouldReceive('bulkUpdateReadState')->once()->with([10], true)->andReturn(2);
        $repository->shouldReceive('findBroadcast')->once()->with(10)->andReturn($updatedBroadcast);

        $result = (new NotificationService($repository))->toggleReadState(10);

        $this->assertSame($updatedBroadcast, $result);
    }

    public function test_header_notifications_returns_empty_values_when_recipient_cannot_be_resolved(): void
    {
        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $service = new NotificationService($repository);

        $result = $service->getHeaderNotifications(null, null, null);

        $this->assertInstanceOf(Collection::class, $result['notifications']);
        $this->assertTrue($result['notifications']->isEmpty());
        $this->assertSame(0, $result['unread_count']);
    }

    public function test_mark_all_as_read_returns_affected_count_and_zero_unread(): void
    {
        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('markAllAsReadForRecipient')->once()->with(10)->andReturn(3);

        $result = (new NotificationService($repository))->markAllRecipientNotificationsAsRead(10, null, null);

        $this->assertSame([
            'affected' => 3,
            'unread_count' => 0,
        ], $result);
    }

    public function test_mark_one_notification_as_read_returns_the_updated_unread_count(): void
    {
        $notification = new Notification;
        $notification->forceFill(['id' => 20, 'user_id' => 10, 'is_read' => true]);

        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('markAsReadForRecipient')->once()->with(20, 10)->andReturn($notification);
        $repository->shouldReceive('countUnreadForRecipient')->once()->with(10)->andReturn(2);

        $result = (new NotificationService($repository))->markRecipientNotificationAsRead(20, 10, null, null);

        $this->assertSame($notification, $result['notification']);
        $this->assertSame(2, $result['unread_count']);
    }

    public function test_delete_notification_requires_the_broadcast_to_exist(): void
    {
        $broadcast = new NotificationBroadcast;
        $broadcast->forceFill(['id' => 10]);

        $repository = Mockery::mock(NotificationRepositoryInterface::class);
        $repository->shouldReceive('findBroadcast')->once()->with(10)->andReturn($broadcast);
        $repository->shouldReceive('bulkDelete')->once()->with([10])->andReturn(1);

        $this->assertTrue((new NotificationService($repository))->deleteNotification(10));
    }
}
