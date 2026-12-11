<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\NotificationBroadcast;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'broadcast_id' => NotificationBroadcast::factory(),
            'type' => 'guide',
            'title' => fake()->sentence(),
            'content' => fake()->paragraph(),
            'is_read' => false,
            'created_at' => microtime(true),
        ];
    }
}
