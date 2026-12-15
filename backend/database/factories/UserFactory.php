<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'student',
            'student_code' => 'SV'.fake()->unique()->numerify('########'),
            'phone' => fake()->numerify('09########'),
            'avatar' => null,
            'gender' => fake()->randomElement(['male', 'female', 'other']),
            'status' => 'active',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Configure the user as a student with an optional student code.
     */
    public function student(?string $studentCode = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'student',
            'student_code' => $studentCode ?? 'SV'.fake()->unique()->numerify('########'),
        ]);
    }

    /**
     * Configure the user as a teacher.
     */
    public function teacher(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'teacher',
            'student_code' => null,
        ]);
    }

    /**
     * Configure the user as an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'student_code' => null,
        ]);
    }

    /**
     * Configure the user account as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
