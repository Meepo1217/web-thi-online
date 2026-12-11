<?php

namespace App\Models;

use Database\Factories\NotificationBroadcastFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'target',
    'type',
    'title',
    'content',
    'created_at',
])]
class NotificationBroadcast extends Model
{
    /** @use HasFactory<NotificationBroadcastFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Get the per-recipient notification records for this broadcast.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'broadcast_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'float',
        ];
    }
}
