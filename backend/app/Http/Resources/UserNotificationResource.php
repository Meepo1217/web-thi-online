<?php

namespace App\Http\Resources;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin Notification
 */
class UserNotificationResource extends JsonResource
{
    private const TYPE_LABELS = [
        'emergency' => 'Khẩn cấp',
        'appeal' => 'Phúc khảo',
        'session' => 'Ca thi',
        'rules' => 'Quy chế',
        'feature' => 'Tính năng',
        'guide' => 'Hướng dẫn',
        'notice' => 'Thông báo',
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
        $typeLabel = self::TYPE_LABELS[$this->type] ?? ucfirst((string) $this->type);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'broadcast_id' => $this->broadcast_id,
            'type' => $this->type,
            'type_label' => $typeLabel,
            'badge_class' => 'type-'.$this->type,
            'title' => $this->title,
            'content' => $this->content,
            'is_read' => (bool) $this->is_read,
            'created_at' => $timestamp,
            'time' => $date->format('H:i'),
            'date' => $date->format('d/m/Y'),
        ];
    }
}

