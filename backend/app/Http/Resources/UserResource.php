<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'student_code' => $this->student_code,
            'role' => $this->role instanceof \BackedEnum ? $this->role->value : $this->role,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : $this->status,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'avatar_url' => $this->resolveAvatarUrl($request),
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * Build an absolute public URL for the stored avatar using the current request host.
     */
    private function resolveAvatarUrl(Request $request): ?string
    {
        if (! is_string($this->avatar) || $this->avatar === '') {
            return null;
        }

        if (Str::startsWith($this->avatar, ['http://', 'https://'])) {
            return $this->avatar;
        }

        return $request->getSchemeAndHttpHost().'/storage/'.ltrim($this->avatar, '/');
    }
}
