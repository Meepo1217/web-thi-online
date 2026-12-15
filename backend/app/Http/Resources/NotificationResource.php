<?php

namespace App\Http\Resources;

use App\Models\NotificationBroadcast;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin NotificationBroadcast
 */
class NotificationResource extends JsonResource
{
    private const TYPE_LABELS = [
        'emergency' => 'Khẩn cấp',
        'appeal' => 'Phúc khảo',
        'session' => 'Ca thi',
        'rules' => 'Quy chế',
        'feature' => 'Tính năng',
        'guide' => 'Hướng dẫn',
    ];

    private const CATEGORY_LABELS = [
        'emergency' => 'Sự cố máy chủ & Khẩn cấp',
        'appeal' => 'Phúc khảo & Kết quả',
        'session' => 'Lịch thi & Ca thi',
        'rules' => 'Quy chế & Quy định',
        'feature' => 'Tính năng',
        'guide' => 'Hướng dẫn kỹ thuật',
    ];

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $timestamp = (float) $this->created_at;
        $date = Carbon::createFromTimestamp($timestamp);
        $typeLabel = self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
        $recipientCount = (int) ($this->notifications_count ?? 0);
        $readCount = (int) ($this->read_notifications_count ?? 0);
        $unreadCount = (int) ($this->unread_notifications_count ?? 0);
        $isRead = $recipientCount > 0 && $unreadCount === 0;
        $status = $isRead ? 'read' : 'unread';
        $statusLabel = $isRead ? 'Đã đọc' : 'Chưa đọc';
        $isEmergency = $this->type === 'emergency';

        return [
            'id' => $this->id,
            'user_id' => null,
            'type' => $this->type,
            'type_label' => $typeLabel,
            'typeLabel' => $typeLabel,
            'category' => self::CATEGORY_LABELS[$this->type] ?? $typeLabel,
            'badge_class' => 'type-'.$this->type,
            'badgeClass' => 'type-'.$this->type,
            'is_emergency' => $isEmergency,
            'isEmergency' => $isEmergency,
            'title' => $this->title,
            'content' => $this->content,
            'body' => $this->content,
            'greeting' => null,
            'start_time' => null,
            'startTime' => null,
            'end_time' => null,
            'endTime' => null,
            'impact' => null,
            'hasSchedule' => false,
            'is_read' => $isRead,
            'status' => $status,
            'status_label' => $statusLabel,
            'statusLabel' => $statusLabel,
            'target' => $this->target,
            'recipient' => null,
            'recipient_count' => $recipientCount,
            'read_count' => $readCount,
            'unread_count' => $unreadCount,
            'created_at' => $timestamp,
            'time' => $date->format('H:i'),
            'date' => $date->format('d/m/Y'),
        ];
    }
}
