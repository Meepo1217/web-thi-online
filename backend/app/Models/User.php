<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'student_code',
    'phone',
    'class_room',
    'avatar',
    'gender',
    'date_of_birth',
    'status',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Default attribute values mirrored from the database schema.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'student',
        'status' => 'active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date:Y-m-d',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * Determine whether the user is a student.
     */
    public function isStudent(): bool
    {
        $role = $this->role instanceof UserRole ? $this->role->value : $this->role;

        return $role === UserRole::Student->value;
    }

    /**
     * Determine whether the user account is active.
     */
    public function isActive(): bool
    {
        $status = $this->status instanceof UserStatus ? $this->status->value : $this->status;

        return $status === UserStatus::Active->value;
    }

    public function createdQuestions(): HasMany
    {
        return $this->hasMany(Question::class, 'created_by');
    }

    public function createdExams(): HasMany
    {
        return $this->hasMany(Exam::class, 'created_by');
    }

    public function createdExamSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class, 'created_by');
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }
}
