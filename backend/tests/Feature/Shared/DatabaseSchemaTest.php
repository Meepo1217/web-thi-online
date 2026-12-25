<?php

namespace Tests\Feature\Shared;

use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamCriterion;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_expected_domain_tables_exist(): void
    {
        $tables = [
            'users',
            'subjects',
            'chapters',
            'questions',
            'answers',
            'exams',
            'exam_questions',
            'exam_criteria',
            'exam_sessions',
            'exam_results',
            'exam_result_questions',
            'student_answers',
            'exam_violations',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_full_exam_and_anti_cheating_relationships_work(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'student_code' => null]);
        $student = User::factory()->create(['role' => 'student']);

        $subject = Subject::create([
            'code' => 'WEB101',
            'name' => 'Lap trinh Web',
            'description' => 'Mon hoc Laravel va React',
        ]);

        $chapter = Chapter::create([
            'subject_id' => $subject->id,
            'name' => 'Chuong 1: Co ban',
            'order' => 1,
        ]);

        $question = Question::create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'content' => 'Laravel la framework cua ngon ngu nao?',
            'type' => 'single_choice',
            'difficulty' => 'easy',
            'explanation' => 'Laravel duoc viet bang PHP.',
            'created_by' => $teacher->id,
            'status' => 'active',
        ]);

        $correctAnswer = Answer::create([
            'question_id' => $question->id,
            'content' => 'PHP',
            'is_correct' => true,
            'order' => 1,
        ]);

        $exam = Exam::create([
            'subject_id' => $subject->id,
            'code' => 'EX-WEB-01',
            'title' => 'Kiem tra giua ky',
            'duration' => 45,
            'total_questions' => 1,
            'pass_score' => 5.00,
            'shuffle_questions' => true,
            'shuffle_answers' => true,
            'status' => 'published',
            'created_by' => $teacher->id,
        ]);

        ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_id' => $question->id,
            'score' => 10.00,
            'order' => 1,
        ]);

        ExamCriterion::create([
            'exam_id' => $exam->id,
            'chapter_id' => $chapter->id,
            'difficulty' => 'easy',
            'quantity' => 1,
            'score_per_question' => 10.00,
        ]);

        $session = ExamSession::create([
            'exam_id' => $exam->id,
            'created_by' => $teacher->id,
            'title' => 'Ca thi sang thu 2',
            'room' => 'HA6 - P.305',
            'department' => 'CNTT',
            'session_type' => 'official',
            'visibility' => 'private',
            'access_code' => '6868',
            'duration' => 45,
            'start_time' => now(),
            'end_time' => now()->addHours(2),
            'max_attempts' => 1,
            'max_violations' => 3,
            'status' => 'ongoing',
        ]);

        $result = ExamResult::create([
            'exam_session_id' => $session->id,
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'score' => 10.00,
            'status' => 'submitted',
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'violation_count' => 1,
        ]);

        $resultQuestion = ExamResultQuestion::create([
            'exam_result_id' => $result->id,
            'question_id' => $question->id,
            'score' => 10.00,
            'order' => 1,
            'shuffled_answer_ids' => [$correctAnswer->id],
        ]);

        $studentAnswer = StudentAnswer::create([
            'exam_result_id' => $result->id,
            'question_id' => $question->id,
            'answer_id' => $correctAnswer->id,
            'is_correct' => true,
            'score_earned' => 10.00,
        ]);

        $essayAnswer = StudentAnswer::create([
            'exam_result_id' => $result->id,
            'question_id' => $question->id,
            'answer_id' => null,
            'essay_content' => 'Cau tra loi tu luan',
        ]);

        $violation = ExamViolation::create([
            'exam_result_id' => $result->id,
            'type' => 'tab_switch',
            'detail' => 'Chuyen sang tab khac 5 giay',
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'occurred_at' => now(),
        ]);

        $this->assertCount(1, $subject->chapters);
        $this->assertCount(1, $exam->questions);
        $this->assertCount(1, $exam->criteria);
        $this->assertCount(1, $session->results);
        $this->assertSame([$correctAnswer->id], $resultQuestion->fresh()->shuffled_answer_ids);
        $this->assertTrue($studentAnswer->is_correct);
        $this->assertNull($essayAnswer->answer_id);
        $this->assertSame('tab_switch', $result->violations->first()->type);
        $this->assertSame($result->id, $violation->examResult->id);
    }

    public function test_database_seeder_populates_complete_test_dataset(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'gv.nguyenan@eduquiz.vn']);
        $this->assertSame(5, Subject::count());
        $this->assertSame(20, Chapter::count());
        $this->assertSame(120, Question::count());
        $this->assertSame(480, Answer::count());
        $this->assertSame(10, Exam::count());
        $this->assertSame(4, ExamSession::count());
        $this->assertGreaterThan(0, ExamResult::count());
    }
}
