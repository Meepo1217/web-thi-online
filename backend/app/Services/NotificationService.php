<?php

namespace App\Services;

use App\Models\NotificationBroadcast;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificationService extends BaseService
{
    private const CATEGORY_TYPES = [
        'Sự cố máy chủ & Khẩn cấp' => 'emergency',
        'Bảo trì hệ thống' => 'emergency',
        'Quy chế & Quy định' => 'rules',
        'Lịch thi & Ca thi' => 'session',
        'Phúc khảo & Kết quả' => 'appeal',
        'Tính năng' => 'feature',
        'Hướng dẫn kỹ thuật' => 'guide',
    ];

    private const TARGET_ROLES = [
        'Thí sinh' => ['student', 'Thí sinh', 'Sinh viên'],
        'Giảng viên' => ['teacher', 'Giảng viên'],
    ];

    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository
    ) {}

    /**
     * Get paginated broadcasts and read-state statistics.
     *
     * @param  array<string, mixed>  $filters
     * @return array{paginator: LengthAwarePaginator, kpi: array{total: int, read: int, unread: int, emergency: int}}
     */
    public function listNotifications(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 10);

        return [
            'paginator' => $this->notificationRepository->paginateWithFilters($filters, $perPage),
            'kpi' => $this->notificationRepository->getKpiStats(),
        ];
    }

    /**
     * Find a notification by ID.
     */
    public function getNotificationById(int|string $id): NotificationBroadcast
    {
        return $this->notificationRepository->findBroadcast($id);
    }

    /**
     * Create a broadcast and one notification for each selected recipient.
     *
     * @param  array<string, mixed>  $data
     */
    public function createNotification(array $data): int
    {
        $userIds = $this->resolveRecipientIds($data);
        $payload = $this->normalizePayload($data);
        $payload['is_read'] ??= false;
        $createdAt = microtime(true);

        return DB::transaction(function () use ($data, $payload, $userIds, $createdAt): int {
            $broadcast = $this->notificationRepository->createBroadcast([
                'target' => $data['target'],
                'type' => $payload['type'],
                'title' => $payload['title'],
                'content' => $payload['content'],
                'created_at' => $createdAt,
            ]);

            $payload['created_at'] = $createdAt;

            return $this->notificationRepository->createForUsers($userIds, $payload, $broadcast->id);
        });
    }

    /**
     * Update a broadcast and its per-recipient notification content.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateNotification(int|string $id, array $data): NotificationBroadcast
    {
        $payload = $this->normalizePayload($data);
        $broadcast = $this->notificationRepository->updateBroadcast($id, $payload);

        if (array_key_exists('is_read', $payload)) {
            $this->notificationRepository->bulkUpdateReadState([$id], (bool) $payload['is_read']);

            return $this->notificationRepository->findBroadcast($id);
        }

        return $broadcast;
    }

    /**
     * Mark broadcasts read/unread, or delete them.
     *
     * @param  array<int, int|string>  $ids
     */
    public function bulkAction(array $ids, string $action): int
    {
        return match ($action) {
            'read' => $this->notificationRepository->bulkUpdateReadState($ids, true),
            'unread' => $this->notificationRepository->bulkUpdateReadState($ids, false),
            'delete' => $this->notificationRepository->bulkDelete($ids),
        };
    }

    /**
     * Set or toggle the read state for every recipient in a broadcast.
     */
    public function toggleReadState(int|string $id, ?bool $isRead = null): NotificationBroadcast
    {
        $broadcast = $this->getNotificationById($id);
        $isCurrentlyRead = (int) $broadcast->notifications_count > 0
            && (int) $broadcast->unread_notifications_count === 0;
        $nextIsRead = $isRead ?? ! $isCurrentlyRead;

        $this->notificationRepository->bulkUpdateReadState([$id], $nextIsRead);

        return $this->notificationRepository->findBroadcast($id);
    }

    /**
     * Remove a notification.
     */
    public function deleteNotification(int|string $id): bool
    {
        return $this->notificationRepository->bulkDelete([$id]) > 0;
    }

    /**
     * Resolve users selected by a broadcast target.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function resolveRecipientIds(array $data): array
    {
        $query = User::query()->where('status', 'active');
        $targetRoles = self::TARGET_ROLES[$data['target']] ?? [];

        if ($targetRoles !== []) {
            $query->whereIn('role', $targetRoles);
        }

        $userIds = $query->pluck('id')->map(
            static fn (int|string $id): int => (int) $id
        )->all();

        if ($userIds === []) {
            throw ValidationException::withMessages([
                'target' => 'Không tìm thấy người nhận phù hợp để gửi thông báo.',
            ]);
        }

        return $userIds;
    }

    /**
     * Normalize management-form fields to notification columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        $payload = array_intersect_key($data, array_flip([
            'type',
            'title',
            'content',
            'is_read',
        ]));

        if (! isset($payload['type']) && isset($data['category'])) {
            $payload['type'] = self::CATEGORY_TYPES[$data['category']] ?? 'notice';
        }

        if (! isset($payload['content'])) {
            $contentParts = array_filter([
                $data['greeting'] ?? null,
                $data['body'] ?? null,
            ], static fn (mixed $part): bool => is_string($part) && trim($part) !== '');

            $payload['content'] = implode("\n\n", $contentParts);
        }

        $scheduleParts = [];
        if (isset($data['startTime'])) {
            $scheduleParts[] = 'Thời gian bắt đầu: '.$data['startTime'];
        }
        if (isset($data['endTime'])) {
            $scheduleParts[] = 'Thời gian dự kiến hoàn tất: '.$data['endTime'];
        }
        if (isset($data['impact']) && trim((string) $data['impact']) !== '') {
            $scheduleParts[] = 'Tác động: '.$data['impact'];
        }
        if ($scheduleParts !== []) {
            $payload['content'] = trim($payload['content'])."\n\n".implode("\n", $scheduleParts);
        }

        return $payload;
    }
}
