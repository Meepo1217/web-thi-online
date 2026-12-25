<?php

namespace Tests\Feature\Teacher;

use App\Models\Exam;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_attempts_migration_restores_missing_column_and_defaults_existing_rows(): void
    {
        $subject = Subject::factory()->create();

        DB::table('exams')->insert([
            'subject_id' => $subject->id,
            'code' => 'LEGACY-EXAM',
            'title' => 'Legacy exam',
            'name' => 'Legacy exam',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::table('exams', function (Blueprint $table): void {
            $table->dropColumn('attempts');
        });

        $migration = require database_path('migrations/2026_12_11_151501_add_attempts_to_exams_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('exams', 'attempts'));
        $this->assertDatabaseHas('exams', [
            'code' => 'LEGACY-EXAM',
            'attempts' => 0,
        ]);
    }

    public function test_legacy_exam_columns_are_mapped_to_fields_used_by_admin_management(): void
    {
        $subject = Subject::factory()->create();

        Schema::table('exams', function (Blueprint $table): void {
            $table->dropColumn(['name', 'duration_minutes', 'question_count']);
            if (! Schema::hasColumn('exams', 'title')) {
                $table->string('title')->nullable();
            }
            if (! Schema::hasColumn('exams', 'duration')) {
                $table->unsignedSmallInteger('duration')->nullable();
            }
            if (! Schema::hasColumn('exams', 'total_questions')) {
                $table->unsignedSmallInteger('total_questions')->nullable();
            }
        });

        DB::table('exams')->insert([
            'subject_id' => $subject->id,
            'code' => 'LEGACY-MAP',
            'title' => 'Đề kiểm tra cũ',
            'duration' => 45,
            'total_questions' => 25,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_11_153346_normalize_legacy_exams_schema.php');
        $migration->up();

        $this->assertDatabaseHas('exams', [
            'code' => 'LEGACY-MAP',
            'name' => 'Đề kiểm tra cũ',
            'duration_minutes' => 45,
            'question_count' => 25,
        ]);
    }

    public function test_exam_listing_searches_filters_and_returns_kpis(): void
    {
        $math = Subject::factory()->create(['name' => 'Toán cao cấp']);
        Exam::factory()->create([
            'code' => 'MATH-01',
            'name' => 'Kiểm tra Giải tích',
            'subject_id' => $math->id,
            'status' => 'active',
            'attempts' => 25,
            'password_enabled' => true,
            'password' => 'DO-NOT-EXPOSE',
        ]);
        Exam::factory()->create([
            'code' => 'MATH-02',
            'name' => 'Ôn tập Đại số',
            'subject_id' => $math->id,
            'status' => 'locked',
            'attempts' => 8,
        ]);
        Exam::factory()->create([
            'code' => 'BIO-01',
            'name' => 'Kiểm tra Sinh học',
            'status' => 'active',
            'attempts' => 12,
        ]);

        $this->getJson("/api/admin/exams?search=toán&subject_id={$math->id}&status=active&per_page=1")
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'MATH-01')
            ->assertJsonPath('data.0.subject', 'Toán cao cấp')
            ->assertJsonPath('data.0.attempts', 25)
            ->assertJsonPath('data.0.password', null)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('kpi.total', 3)
            ->assertJsonPath('kpi.attempts', 45)
            ->assertJsonPath('kpi.active', 2)
            ->assertJsonPath('kpi.locked', 1);
    }

    public function test_create_exam_accepts_frontend_fields_and_persists_settings_and_questions(): void
    {
        $owner = User::factory()->create(['name' => 'Nguyễn Minh Anh']);
        $subject = Subject::factory()->create(['name' => 'Toán học']);

        $response = $this->postJson('/api/admin/exams', [
            'code' => ' exam-2027-01 ',
            'name' => 'Đề thi thử Toán',
            'subject' => 'Toán học',
            'createdBy' => $owner->id,
            'description' => 'Đề kiểm tra chương trình học.',
            'duration' => 90,
            'questionCount' => 1,
            'attempts' => 999,
            'status' => 'upcoming',
            'privacy' => 'private',
            'passwordEnabled' => true,
            'password' => 'EXAM-SECRET',
            'settings' => [
                'startDate' => '2026-12-15',
                'startTime' => '08:30',
                'endDate' => '2026-12-15',
                'endTime' => '10:00',
                'maxAttempts' => 2,
                'randomizeQuestions' => true,
                'difficultyMatrix' => [1, 0, 0, 0],
            ],
            'questionItems' => [[
                'stem' => 'Một cộng một bằng bao nhiêu?',
                'options' => ['1', '2', '3', '4'],
                'answerIndex' => 1,
                'explanation' => 'Cộng hai số đơn vị.',
                'difficulty' => 'Nhận biết',
                'score' => 1,
            ]],
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.code', 'EXAM-2027-01')
            ->assertJsonPath('data.subject_id', $subject->id)
            ->assertJsonPath('data.subject', 'Toán học')
            ->assertJsonPath('data.created_by', $owner->id)
            ->assertJsonPath('data.duration', 90)
            ->assertJsonPath('data.questions', 1)
            ->assertJsonPath('data.attempts', 0)
            ->assertJsonPath('data.password', 'EXAM-SECRET')
            ->assertJsonPath('data.settings.maxAttempts', 2)
            ->assertJsonPath('data.questionItems.0.score', 1);

        $examId = $response->json('data.id');
        $this->assertDatabaseHas('exams', [
            'id' => $examId,
            'code' => 'EXAM-2027-01',
            'subject_id' => $subject->id,
            'created_by' => $owner->id,
            'duration_minutes' => 90,
            'question_count' => 1,
            'password_enabled' => true,
        ]);
        $this->assertNotSame('EXAM-SECRET', DB::table('exams')->where('id', $examId)->value('password'));
    }

    public function test_exam_update_show_status_and_delete_work(): void
    {
        $exam = Exam::factory()->create([
            'code' => 'EXAM-100',
            'name' => 'Đề ban đầu',
            'settings' => ['maxAttempts' => 1],
            'question_items' => [['stem' => 'Câu hỏi cũ']],
            'starts_at' => '2026-12-15 10:00:00',
            'ends_at' => '2026-12-16 10:00:00',
        ]);

        $this->patchJson("/api/admin/exams/{$exam->id}", [
            'ends_at' => '2026-12-14 10:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ends_at'])
            ->assertJsonPath('errors.ends_at.0', 'Thời gian đóng đề phải sau thời gian mở đề.');

        $this->putJson("/api/admin/exams/{$exam->id}", [
            'code' => 'exam-100',
            'name' => 'Đề đã cập nhật',
            'duration' => 120,
            'settings' => ['maxAttempts' => 3],
            'questionItems' => [['stem' => 'Câu hỏi mới']],
        ])
            ->assertOk()
            ->assertJsonPath('data.code', 'EXAM-100')
            ->assertJsonPath('data.name', 'Đề đã cập nhật')
            ->assertJsonPath('data.duration', 120)
            ->assertJsonPath('data.settings.maxAttempts', 3)
            ->assertJsonPath('data.questionItems.0.stem', 'Câu hỏi mới');

        $this->assertDatabaseHas('exams', [
            'id' => $exam->id,
            'name' => 'Đề đã cập nhật',
            'duration_minutes' => 120,
        ]);

        $this->getJson("/api/admin/exams/{$exam->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $exam->id)
            ->assertJsonPath('data.name', 'Đề đã cập nhật');

        $this->patchJson("/api/admin/exams/{$exam->id}/status", ['status' => 'locked'])
            ->assertOk()
            ->assertJsonPath('data.status', 'locked')
            ->assertJsonPath('data.statusLabel', 'Bị khóa');

        $this->deleteJson("/api/admin/exams/{$exam->id}")
            ->assertOk();

        $this->assertDatabaseMissing('exams', ['id' => $exam->id]);
    }

    public function test_exam_validation_rejects_missing_fields_invalid_relations_duplicate_codes_and_bad_times(): void
    {
        Exam::factory()->create(['code' => 'EXAM-200']);

        $this->postJson('/api/admin/exams', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name', 'subject', 'duration_minutes', 'question_count']);

        $this->postJson('/api/admin/exams', [
            'code' => 'exam-200',
            'name' => 'Đề thi bị trùng mã',
            'subject_id' => 999999,
            'duration' => 90,
            'questionCount' => 20,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'subject_id']);

        $this->postJson('/api/admin/exams', [
            'code' => 'EXAM-201',
            'name' => 'Đề thi sai thời gian',
            'subject' => 'Toán học',
            'duration' => 90,
            'questionCount' => 20,
            'settings' => [
                'startDate' => '2026-12-15',
                'startTime' => '10:00',
                'endDate' => '2026-12-15',
                'endTime' => '09:00',
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ends_at'])
            ->assertJsonPath('errors.ends_at.0', 'Thời gian đóng đề phải sau thời gian mở đề.');

        $this->postJson('/api/admin/exams', [
            'code' => 'EXAM-202',
            'name' => 'Đề bảo vệ thiếu mật khẩu',
            'subject' => 'Toán học',
            'duration' => 90,
            'questionCount' => 20,
            'passwordEnabled' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password'])
            ->assertJsonPath('errors.password.0', 'Vui lòng nhập mật khẩu khi bật bảo vệ đề thi.');

        $this->assertDatabaseCount('exams', 1);
    }

    public function test_bulk_exam_actions_change_only_selected_records_and_reject_invalid_ids(): void
    {
        $exams = Exam::factory()->count(3)->create(['status' => 'upcoming']);
        $selectedIds = $exams->take(2)->modelKeys();

        $this->postJson('/api/admin/exams/bulk', [
            'ids' => $selectedIds,
            'action' => 'lock',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertSame(2, Exam::query()->whereIn('id', $selectedIds)->where('status', 'locked')->count());
        $this->assertDatabaseHas('exams', ['id' => $exams->last()->id, 'status' => 'upcoming']);

        $this->postJson('/api/admin/exams/bulk', [
            'ids' => [999999],
            'action' => 'delete',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.0']);

        $this->postJson('/api/admin/exams/bulk', [
            'ids' => $selectedIds,
            'action' => 'delete',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertDatabaseCount('exams', 1);
    }
}
