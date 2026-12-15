<?php

namespace App\Http\Resources;

use App\Models\User;
use BackedEnum;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin User
 */
class AdminUserResource extends JsonResource
{
    private const ROLE_LABELS = [
        'super-admin' => 'SUPER ADMIN',
        'admin' => 'QUẢN TRỊ VIÊN',
        'teacher' => 'GIẢNG VIÊN',
        'student' => 'SINH VIÊN',
    ];

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $displayName = $this->name ?? '';
        $avatarUrl = null;
        if (is_string($this->avatar) && $this->avatar !== '') {
            /** @var FilesystemAdapter $publicDisk */
            $publicDisk = Storage::disk('public');
            $avatarUrl = str_starts_with($this->avatar, 'http')
                ? $this->avatar
                : $publicDisk->url($this->avatar);
        }

        $roleValue = $this->role instanceof BackedEnum ? $this->role->value : ($this->role ?? 'student');
        $statusValue = $this->status instanceof BackedEnum ? $this->status->value : ($this->status ?? 'active');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'fullname' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'student_code' => $this->student_code,
            'class_room' => $this->class_room,
            'classRoom' => $this->class_room,
            'role' => $roleValue,
            'role_label' => self::ROLE_LABELS[$roleValue] ?? 'SINH VIÊN',
            'gender' => $this->gender,
            'status' => $statusValue,
            'avatar' => $this->avatar,
            'avatar_url' => $avatarUrl,
            'initials' => $this->buildInitials($displayName),
            'verified' => $this->email_verified_at !== null,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function buildInitials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $initials = '';
        foreach (array_slice($words, 0, 3) as $word) {
            if ($word !== '') {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
            }
        }

        return $initials !== '' ? $initials : 'U';
    }
}
