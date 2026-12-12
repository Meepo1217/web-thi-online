<?php

namespace App\Repositories\Eloquent;

use App\Models\Notification;
use App\Models\NotificationBroadcast;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class NotificationRepository extends BaseRepository implements NotificationRepositoryInterface
{
    public function __construct(Notification $model)
    {
        parent::__construct($model);
    }

    /**
     * @param  array{search?: ?string, type?: ?string, target?: ?string, user_id?: int|string|null, is_read?: bool|int|string|null, time?: ?string, sort?: ?string}  $filters
     */
    public function paginateWithFilters(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = NotificationBroadcast::query()
            ->whereHas('notifications')
            ->withCount([
                'notifications',
                'notifications as read_notifications_count' => fn (Builder $builder) => $builder->where('is_read', true),
                'notifications as unread_notifications_count' => fn (Builder $builder) => $builder->where('is_read', false),
            ]);

        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');
        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw('LOWER(title) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(content) LIKE ?', [$pattern])
                    ->orWhereHas('notifications.user', function (Builder $userQuery) use ($pattern): void {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', [$pattern])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
                    });
            });
        }

        $type = trim((string) ($filters['type'] ?? 'all'));
        if ($type !== '' && $type !== 'all') {
            $query->where('type', $type);
        }

        $target = match ((string) ($filters['target'] ?? 'all')) {
            'school' => 'Toàn bộ người dùng',
            'student' => 'Thí sinh',
            'teacher' => 'Giảng viên',
            default => null,
        };
        if ($target !== null) {
            $query->where('target', $target);
        }

        if (isset($filters['user_id'])) {
            $query->whereHas('notifications', fn (Builder $builder) => $builder->where('user_id', $filters['user_id']));
        }

        if (array_key_exists('is_read', $filters) && $filters['is_read'] !== null) {
            if ((bool) $filters['is_read']) {
                $query->whereDoesntHave(
                    'notifications',
                    fn (Builder $builder) => $builder->where('is_read', false)
                );
            } else {
                $query->whereHas(
                    'notifications',
                    fn (Builder $builder) => $builder->where('is_read', false)
                );
            }
        }

        match ((string) ($filters['time'] ?? 'all')) {
            '7d' => $query->where('created_at', '>=', now()->subDays(7)->getTimestamp()),
            '30d' => $query->where('created_at', '>=', now()->subDays(30)->getTimestamp()),
            'oct-2026' => $query->whereBetween('created_at', [
                strtotime('2026-10-01 00:00:00'),
                strtotime('2026-11-01 00:00:00') - 1,
            ]),
            default => null,
        };

        match ((string) ($filters['sort'] ?? 'latest')) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return $query->paginate(max(1, min($perPage, 100)));
    }

    /**
     * @return array{total: int, read: int, unread: int, emergency: int}
     */
    public function getKpiStats(): array
    {
        $broadcasts = NotificationBroadcast::query()->whereHas('notifications');

        return [
            'total' => (clone $broadcasts)->count(),
            'read' => (clone $broadcasts)
                ->whereDoesntHave('notifications', fn (Builder $builder) => $builder->where('is_read', false))
                ->count(),
            'unread' => (clone $broadcasts)
                ->whereHas('notifications', fn (Builder $builder) => $builder->where('is_read', false))
                ->count(),
            'emergency' => (clone $broadcasts)->where('type', 'emergency')->count(),
        ];
    }

    /**
     * @param  array{target: string, type: string, title: string, content: string, created_at: float}  $data
     */
    public function createBroadcast(array $data): NotificationBroadcast
    {
        return NotificationBroadcast::query()->create($data);
    }

    /**
     * @param  array<int, int>  $userIds
     * @param  array{type: string, title: string, content: string, is_read: bool, created_at: float}  $data
     */
    public function createForUsers(array $userIds, array $data, int $broadcastId): int
    {
        $created = 0;

        foreach (array_chunk($userIds, 500) as $userIdChunk) {
            $rows = [];
            foreach ($userIdChunk as $userId) {
                $rows[] = [
                    'user_id' => $userId,
                    'broadcast_id' => $broadcastId,
                    'type' => $data['type'],
                    'title' => $data['title'],
                    'content' => $data['content'],
                    'is_read' => $data['is_read'],
                    'created_at' => $data['created_at'],
                ];
            }

            $this->model->newQuery()->insert($rows);
            $created += count($rows);
        }

        return $created;
    }

    public function findBroadcast(int|string $id): NotificationBroadcast
    {
        return NotificationBroadcast::query()
            ->withCount([
                'notifications',
                'notifications as read_notifications_count' => fn (Builder $builder) => $builder->where('is_read', true),
                'notifications as unread_notifications_count' => fn (Builder $builder) => $builder->where('is_read', false),
            ])
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBroadcast(int|string $id, array $data): NotificationBroadcast
    {
        $broadcast = NotificationBroadcast::query()->findOrFail($id);
        $broadcast->update(array_intersect_key($data, array_flip(['type', 'title', 'content'])));

        $notificationData = array_intersect_key($data, array_flip(['type', 'title', 'content']));
        if ($notificationData !== []) {
            $broadcast->notifications()->update($notificationData);
        }

        return $this->findBroadcast($id);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkUpdateReadState(array $ids, bool $isRead): int
    {
        Notification::query()
            ->whereIn('broadcast_id', $ids)
            ->update(['is_read' => $isRead]);

        return count($ids);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function bulkDelete(array $ids): int
    {
        return NotificationBroadcast::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getForRecipient(int $userId, int $limit = 10): Collection
    {
        return $this->model->newQuery()
            ->select([
                'id',
                'user_id',
                'broadcast_id',
                'type',
                'title',
                'content',
                'is_read',
                'created_at',
            ])
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }

    public function countUnreadForRecipient(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    public function markAsReadForRecipient(int $notificationId, ?int $userId = null): Notification
    {
        $query = $this->model->newQuery();
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        /** @var Notification $notification */
        $notification = $query->findOrFail($notificationId);
        if (! $notification->is_read) {
            $notification->is_read = true;
            $notification->save();
        }

        return $notification;
    }

    public function markAllAsReadForRecipient(int $userId): int
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
