<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * Seed sample student accounts for local testing.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'sv21020015@eduquiz.vn'],
            [
                'name' => 'Nguyễn Văn An',
                'student_code' => '21020015',
                'password' => '12345678',
                'role' => 'student',
                'status' => 'active',
            ],
        );
    }
}
