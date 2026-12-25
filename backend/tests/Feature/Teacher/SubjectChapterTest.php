<?php
namespace Tests\Feature\Teacher;
use App\Models\Chapter;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class SubjectChapterTest extends TestCase
{
    use RefreshDatabase;
    public function test_student_cannot_access_teacher_subject_endpoints(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        Sanctum::actingAs($student);
        $this->getJson('/api/v1/teacher/subjects')
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }
    public function test_teacher_can_crud_subjects_and_cannot_delete_subject_with_questions(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'student_code' => null, 'status' => 'active']);
        Sanctum::actingAs($teacher);
        $createResponse = $this->postJson('/api/v1/teacher/subjects', [
            'code' => 'web101',
            'name' => 'Lap trinh Web',
            'description' => 'Laravel & React',
        ]);
        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'WEB101');
        $subjectId = $createResponse->json('data.id');
        $this->getJson('/api/v1/teacher/subjects?search=web')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.code', 'WEB101');
        $this->putJson("/api/v1/teacher/subjects/{$subjectId}", [
            'name' => 'Lap trinh Web Nang cao',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Lap trinh Web Nang cao');
        $question = Question::create([
            'subject_id' => $subjectId,
            'content' => 'Cau hoi test',
            'type' => 'single_choice',
            'difficulty' => 'easy',
            'created_by' => $teacher->id,
            'status' => 'active',
        ]);
        $this->deleteJson("/api/v1/teacher/subjects/{$subjectId}")
            ->assertStatus(422)
            ->assertJson(['success' => false]);
        $question->delete();
        $this->deleteJson("/api/v1/teacher/subjects/{$subjectId}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }
    public function test_teacher_can_crud_chapters_under_subject(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'student_code' => null, 'status' => 'active']);
        Sanctum::actingAs($teacher);
        $subject = Subject::create([
            'code' => 'DB101',
            'name' => 'Co so du lieu',
        ]);
        $first = $this->postJson("/api/v1/teacher/subjects/{$subject->id}/chapters", [
            'name' => 'Chuong 1: Mo hinh ER',
        ])->assertStatus(201)
            ->assertJsonPath('data.order', 1);
        $second = $this->postJson("/api/v1/teacher/subjects/{$subject->id}/chapters", [
            'name' => 'Chuong 2: Chuan hoa',
        ])->assertStatus(201)
            ->assertJsonPath('data.order', 2);
        $this->postJson("/api/v1/teacher/subjects/{$subject->id}/chapters", [
            'name' => 'Chuong 1: Mo hinh ER',
        ])->assertStatus(422);
        $chapterId = $second->json('data.id');
        $this->getJson("/api/v1/teacher/subjects/{$subject->id}/chapters")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
        $this->putJson("/api/v1/teacher/chapters/{$chapterId}", [
            'name' => 'Chuong 2: Chuan hoa du lieu',
            'order' => 3,
        ])->assertStatus(200)
            ->assertJsonPath('data.order', 3);
        $this->deleteJson("/api/v1/teacher/chapters/{$chapterId}")
            ->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('chapters', ['id' => $chapterId]);
        $this->assertDatabaseHas('chapters', ['id' => $first->json('data.id')]);
    }
}
