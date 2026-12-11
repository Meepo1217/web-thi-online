<?php

namespace App\Models;

use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'broadcast_id',
    'type',
    'title',
    'content',
    'is_read',
    'created_at',
])]
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the user who owns this notification.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the broadcast that created this notification.
     */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(NotificationBroadcast::class, 'broadcast_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'broadcast_id' => 'integer',
            'is_read' => 'boolean',
            'created_at' => 'float',
        ];
    }
}
