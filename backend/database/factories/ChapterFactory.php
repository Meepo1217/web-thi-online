<?php

namespace Database\Factories;

use App\Models\Chapter;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chapter>
 */
class ChapterFactory extends Factory
{
    public function definition(): array
    {
        $order = fake()->numberBetween(1, 10);

        return [
            'subject_id' => Subject::factory(),
            'name' => "Chương {$order}: ".fake()->words(4, true),
            'order' => $order,
        ];
    }
}
