<?php

namespace Database\Factories;

use App\Enums\ViolationType;
use App\Models\ExamResult;
use App\Models\ExamViolation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamViolation>
 */
class ExamViolationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement([
            ViolationType::TabSwitch->value,
            ViolationType::ExitFullscreen->value,
            ViolationType::WindowBlur->value,
            ViolationType::CopyPaste->value,
        ]);

        $details = [
            ViolationType::TabSwitch->value => 'Thí sinh chuyển sang tab trình duyệt khác trong giờ thi.',
            ViolationType::ExitFullscreen->value => 'Thí sinh thoát chế độ toàn màn hình.',
            ViolationType::WindowBlur->value => 'Cửa sổ làm bài bị mất tiêu điểm (blur).',
            ViolationType::CopyPaste->value => 'Phát hiện thao tác sao chép/dán nội dung câu hỏi.',
        ];

        return [
            'exam_result_id' => ExamResult::factory(),
            'type' => $type,
            'detail' => $details[$type],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'occurred_at' => now()->subMinutes(fake()->numberBetween(1, 30)),
        ];
    }
}
