<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationRequest;
use App\Http\Requests\UpdateNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\UserNotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Display notifications with filters, pagination, and KPI statistics.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'string', 'max:255'],
            'target' => ['sometimes', 'string', Rule::in(['all', 'school', 'student', 'teacher'])],
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'is_read' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::in(['all', 'read', 'unread'])],
            'time' => ['sometimes', 'string', Rule::in(['all', '7d', '30d', 'oct-2026'])],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'oldest', 'title'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        if (isset($filters['status']) && $filters['status'] !== 'all') {
            $filters['is_read'] = $filters['status'] === 'read';
        }
        $result = $this->notificationService->listNotifications($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => 'success',
            'data' => NotificationResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kpi' => $result['kpi'],
        ]);
    }

    /**
     * Store a newly created notification.
     */
    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $notification = $this->notificationService->createNotification($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => "Đã gửi thông báo tới {$notification} người nhận.",
            'affected' => $notification,
        ], 201);
    }

    /**
     * Display the specified notification.
     */
    public function show(int $id): JsonResponse
    {
        $notification = $this->notificationService->getNotificationById($id);

        return response()->json([
            'status' => 'success',
            'data' => new NotificationResource($notification),
        ]);
    }

    /**
     * Update the specified notification.
     */
    public function update(UpdateNotificationRequest $request, int $id): JsonResponse
    {
        $notification = $this->notificationService->updateNotification($id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thông báo thành công.',
            'data' => new NotificationResource($notification),
        ]);
    }

    /**
     * Mark multiple notifications read/unread, or delete them.
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:notification_broadcasts,id'],
            'action' => ['required', 'string', Rule::in(['delete', 'read', 'unread'])],
        ]);
        $affected = $this->notificationService->bulkAction($validated['ids'], $validated['action']);

        return response()->json([
            'status' => 'success',
            'message' => "Đã xử lý {$affected} thông báo.",
            'affected' => $affected,
        ]);
    }

    /**
     * Set or toggle a notification's read state.
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_read' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::in(['read', 'unread'])],
        ]);
        $isRead = $validated['is_read'] ?? match ($validated['status'] ?? null) {
            'read' => true,
            'unread' => false,
            default => null,
        };
        $notification = $this->notificationService->toggleReadState($id, $isRead);

        return response()->json([
            'status' => 'success',
            'message' => $notification->unread_notifications_count === 0
                ? 'Đã đánh dấu thông báo là đã đọc.'
                : 'Đã đánh dấu thông báo là chưa đọc.',
            'data' => new NotificationResource($notification),
        ]);
    }

    /**
     * Remove the specified notification.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->notificationService->deleteNotification($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa thông báo thành công.',
        ]);
    }

    /**
     * Get recent notifications and unread count for the header bell.
     */
    public function userIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'role' => ['sometimes', 'nullable', 'string', 'max:50'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $result = $this->notificationService->getHeaderNotifications(
            $request->user()?->id ?? (isset($validated['user_id']) ? (int) $validated['user_id'] : null),
            $validated['email'] ?? null,
            $validated['role'] ?? null,
            (int) ($validated['limit'] ?? 10)
        );

        return response()->json([
            'status' => 'success',
            'data' => UserNotificationResource::collection($result['notifications']),
            'unread_count' => $result['unread_count'],
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'role' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $result = $this->notificationService->markRecipientNotificationAsRead(
            $id,
            $request->user()?->id ?? (isset($validated['user_id']) ? (int) $validated['user_id'] : null),
            $validated['email'] ?? null,
            $validated['role'] ?? null
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đã đánh dấu thông báo là đã đọc.',
            'data' => new UserNotificationResource($result['notification']),
            'unread_count' => $result['unread_count'],
        ]);
    }

    /**
     * Mark all notifications for the current recipient as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'role' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $result = $this->notificationService->markAllRecipientNotificationsAsRead(
            $request->user()?->id ?? (isset($validated['user_id']) ? (int) $validated['user_id'] : null),
            $validated['email'] ?? null,
            $validated['role'] ?? null
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đã đánh dấu tất cả thông báo là đã đọc.',
            'affected' => $result['affected'],
            'unread_count' => $result['unread_count'],
        ]);
    }
}
