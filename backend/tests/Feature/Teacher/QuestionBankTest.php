<?php

namespace Tests\Feature\Teacher;

use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_chapter_endpoints_create_update_and_delete_chapters_with_questions(): void
    {
        $subject = Subject::factory()->create();
        $otherSubject = Subject::factory()->create();

        $createResponse = $this->postJson("/api/admin/subjects/{$subject->id}/chapters", [
            'title' => 'Chương đại số',
        ]);
        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.subject_id', $subject->id)
            ->assertJsonPath('data.title', 'Chương đại số')
            ->assertJsonPath('data.question_count', 0);

        $chapterId = $createResponse->json('data.id');
        $question = Question::factory()->create([
            'chapter_id' => $chapterId,
            'subject_id' => $subject->id,
        ]);
        Answer::query()->create([
            'question_id' => $question->id,
            'content' => 'Đáp án',
            'is_correct' => true,
            'order' => 1,
        ]);

        $this->getJson("/api/admin/subjects/{$subject->id}/chapters")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.question_count', 1);

        $this->putJson("/api/admin/subjects/{$subject->id}/chapters/{$chapterId}", [
            'title' => 'Chương đại số nâng cao',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Chương đại số nâng cao');

        $this->getJson("/api/admin/subjects/{$otherSubject->id}/chapters/{$chapterId}")
            ->assertNotFound();

        $this->deleteJson("/api/admin/subjects/{$subject->id}/chapters/{$chapterId}")
            ->assertOk();

        $this->assertDatabaseMissing('chapters', ['id' => $chapterId]);
        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
        $this->assertDatabaseMissing('answers', ['question_id' => $question->id]);
    }

    public function test_questions_can_be_created_listed_viewed_updated_and_deleted(): void
    {
        $chapter = Chapter::factory()->create();
        $payload = [
            'format' => 'single-choice',
            'stem' => 'Giá trị của 2 + 2 là bao nhiêu?',
            'options' => ['3', '4', '5'],
            'answer' => '4',
            'explanation' => 'Cộng hai số tự nhiên.',
            'difficulty' => 'easy',
        ];

        $createResponse = $this->postJson("/api/admin/chapters/{$chapter->id}/questions", $payload);
        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.stem', $payload['stem'])
            ->assertJsonPath('data.options.1', '4')
            ->assertJsonPath('data.answer', '4')
            ->assertJsonPath('data.difficulty', 'easy');

        $questionId = $createResponse->json('data.id');
        $otherChapter = Chapter::factory()->create();
        $this->assertDatabaseHas('questions', [
            'id' => $questionId,
            'chapter_id' => $chapter->id,
            'subject_id' => $chapter->subject_id,
            'content' => $payload['stem'],
        ]);
        $this->assertDatabaseHas('answers', [
            'question_id' => $questionId,
            'content' => '4',
            'is_correct' => true,
        ]);

        $this->getJson("/api/admin/chapters/{$chapter->id}/questions?search=2%20%2B%202")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/chapters/{$chapter->id}/questions/{$questionId}")
            ->assertOk()
            ->assertJsonPath('data.explanation', $payload['explanation']);
        $this->getJson("/api/admin/chapters/{$otherChapter->id}/questions/{$questionId}")
            ->assertNotFound();

        $this->putJson("/api/admin/chapters/{$chapter->id}/questions/{$questionId}", [
            'format' => 'short-answer',
            'stem' => 'Nhập đáp án của 5 x 2.',
            'options' => [],
            'answer' => '10',
            'explanation' => '',
            'difficulty' => 'medium',
        ])
            ->assertOk()
            ->assertJsonPath('data.format', 'short-answer')
            ->assertJsonPath('data.answer', '10');

        $this->deleteJson("/api/admin/chapters/{$chapter->id}/questions/{$questionId}")
            ->assertOk();

        $this->assertDatabaseMissing('questions', ['id' => $questionId]);
    }

    public function test_single_choice_question_requires_a_correct_answer_in_its_options(): void
    {
        $chapter = Chapter::factory()->create();

        $this->postJson("/api/admin/chapters/{$chapter->id}/questions", [
            'format' => 'single-choice',
            'stem' => 'Câu hỏi trắc nghiệm?',
            'options' => ['A', 'B'],
            'answer' => 'C',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answer'])
            ->assertJsonPath('errors.answer.0', 'Đáp án đúng phải trùng với một lựa chọn.');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_true_false_question_requires_a_valid_answer(): void
    {
        $chapter = Chapter::factory()->create();

        $this->postJson("/api/admin/chapters/{$chapter->id}/questions", [
            'format' => 'true-false',
            'stem' => 'Mệnh đề này đúng hay sai?',
            'answer' => 'Không rõ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answer']);

        $this->assertDatabaseCount('questions', 0);
    }
}
