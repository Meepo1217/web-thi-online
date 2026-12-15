<?php

namespace App\Repositories\Contracts;

use App\Models\Notification;
use App\Models\NotificationBroadcast;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface NotificationRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Paginate notification broadcasts using management filters.
     *
     * @param  array{search?: ?string, type?: ?string, target?: ?string, user_id?: int|string|null, is_read?: bool|int|string|null, time?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator;

    /**
     * Get broadcast and read-state counts.
     *
     * @return array{total: int, read: int, unread: int, emergency: int}
     */
    public function getKpiStats(): array;

    /**
     * Create one broadcast record.
     *
     * @param  array{target: string, type: string, title: string, content: string, created_at: float}  $data
     */
    public function createBroadcast(array $data): NotificationBroadcast;

    /**
     * Insert the broadcast's notification for each recipient.
     *
     * @param  array<int, int>  $userIds
     * @param  array{type: string, title: string, content: string, is_read: bool, created_at: float}  $data
     */
    public function createForUsers(array $userIds, array $data, int $broadcastId): int;

    /**
     * Find a broadcast with recipient read-state counts.
     */
    public function findBroadcast(int|string $id): NotificationBroadcast;

    /**
     * Update the broadcast and its per-recipient notification content.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBroadcast(int|string $id, array $data): NotificationBroadcast;

    /**
     * Set the read state for all recipients in multiple broadcasts.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateReadState(array $ids, bool $isRead): int;

    /**
     * Delete multiple broadcasts and their recipient notifications.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int;

    /**
     * Get recent notifications for a specific recipient user.
     *
     * @return Collection<int, Notification>
     */
    public function getForRecipient(int $userId, int $limit = 10): Collection;

    /**
     * Count unread notifications for a specific recipient user.
     */
    public function countUnreadForRecipient(int $userId): int;

    /**
     * Mark a single recipient notification as read.
     */
    public function markAsReadForRecipient(int $notificationId, ?int $userId = null): Notification;

    /**
     * Mark all unread notifications as read for a recipient user.
     */
    public function markAllAsReadForRecipient(int $userId): int;
}
