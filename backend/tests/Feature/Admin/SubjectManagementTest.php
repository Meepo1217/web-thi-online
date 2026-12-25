<?php

namespace Tests\Feature\Admin;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_searches_sorts_and_paginates_subjects_with_kpis(): void
    {
        $mathOwner = User::factory()->create(['name' => 'Nguyễn Văn An']);
        Subject::factory()->create([
            'code' => 'MATH-101',
            'name' => 'Toán cao cấp',
            'created_by' => $mathOwner->id,
        ]);
        $bioOwner = User::factory()->create(['name' => 'Nguyễn Thị Mai']);
        Subject::factory()->create([
            'code' => 'BIO-101',
            'name' => 'Sinh học đại cương',
            'created_by' => $bioOwner->id,
        ]);
        Subject::factory()->create([
            'code' => 'IT-101',
            'name' => 'Nhập môn Công nghệ thông tin',
        ]);

        $this->getJson('/api/admin/subjects?search=nguyễn&sort=code-asc&per_page=1')
            ->assertOk()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'BIO-101')
            ->assertJsonPath('data.0.owner', 'Nguyễn Thị Mai')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('kpi.total', 3)
            ->assertJsonPath('kpi.owners', 3)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'code',
                        'name',
                        'description',
                        'created_by',
                        'owner',
                        'owner_email',
                        'created_at',
                    ],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'kpi' => ['total', 'owners'],
            ]);
    }

    public function test_create_update_show_and_delete_subject_with_frontend_fields(): void
    {
        $createResponse = $this->postJson('/api/admin/subjects', [
            'code' => ' it4043 ',
            'name' => 'Học máy',
            'description' => 'Môn học về học máy.',
            'created_by' => User::factory()->create(['name' => 'Nguyễn Hoàng Nam'])->id,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.code', 'IT4043')
            ->assertJsonPath('data.owner', 'Nguyễn Hoàng Nam')
            ->assertJsonPath('data.description', 'Môn học về học máy.');

        $subjectId = $createResponse->json('data.id');
        $this->assertDatabaseHas('subjects', [
            'id' => $subjectId,
            'code' => 'IT4043',
            'created_by' => $createResponse->json('data.created_by'),
            'description' => 'Môn học về học máy.',
        ]);

        $this->getJson("/api/admin/subjects/{$subjectId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Học máy');

        $newOwner = User::factory()->create(['name' => 'Trần Minh Anh']);
        $this->putJson("/api/admin/subjects/{$subjectId}", [
            'code' => 'it4043',
            'name' => 'Học máy nâng cao',
            'description' => 'Mô tả đã cập nhật.',
            'created_by' => $newOwner->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.code', 'IT4043')
            ->assertJsonPath('data.name', 'Học máy nâng cao')
            ->assertJsonPath('data.description', 'Mô tả đã cập nhật.')
            ->assertJsonPath('data.owner', 'Trần Minh Anh');

        $this->assertDatabaseHas('subjects', [
            'id' => $subjectId,
            'code' => 'IT4043',
            'name' => 'Học máy nâng cao',
            'description' => 'Mô tả đã cập nhật.',
            'created_by' => $newOwner->id,
        ]);

        $this->deleteJson("/api/admin/subjects/{$subjectId}")
            ->assertOk();

        $this->assertDatabaseMissing('subjects', ['id' => $subjectId]);
    }

    public function test_subject_validation_rejects_duplicate_codes_and_empty_payloads(): void
    {
        Subject::factory()->create(['code' => 'IT-201']);

        $this->postJson('/api/admin/subjects', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name', 'created_by']);

        $this->postJson('/api/admin/subjects', [
            'code' => 'it-201',
            'name' => 'Lập trình',
            'created_by' => User::factory()->create()->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code'])
            ->assertJsonPath('errors.code.0', 'Mã môn học đã tồn tại.');

        $this->postJson('/api/admin/subjects', [
            'code' => 'IT-4043',
            'name' => 'Học máy',
            'created_by' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['created_by'])
            ->assertJsonPath('errors.created_by.0', 'Người sở hữu đã chọn không tồn tại.');

        $this->assertDatabaseCount('subjects', 1);
    }

    public function test_missing_subject_detail_and_update_return_404(): void
    {
        $this->getJson('/api/admin/subjects/999999')
            ->assertNotFound();

        $this->putJson('/api/admin/subjects/999999', ['name' => 'Không tồn tại'])
            ->assertNotFound();

        $this->deleteJson('/api/admin/subjects/999999')
            ->assertNotFound();
    }

    public function test_subject_update_and_filters_return_validation_errors(): void
    {
        $subject = Subject::factory()->create(['code' => 'IT-201']);
        $otherSubject = Subject::factory()->create(['code' => 'IT-202']);

        $this->putJson("/api/admin/subjects/{$subject->id}", [
            'code' => 'it-202',
            'created_by' => 999999,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'created_by']);

        $this->getJson('/api/admin/subjects?sort=invalid&per_page=101&page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'per_page', 'page']);

        $this->postJson('/api/admin/subjects/bulk', [
            'ids' => [$otherSubject->id, $otherSubject->id],
            'action' => 'invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.1', 'action']);
    }

    public function test_bulk_delete_removes_only_selected_subjects_and_rejects_invalid_ids(): void
    {
        $subjects = Subject::factory()->count(3)->create();
        $selectedIds = $subjects->take(2)->modelKeys();

        $this->postJson('/api/admin/subjects/bulk', [
            'ids' => $selectedIds,
            'action' => 'delete',
        ])
            ->assertOk()
            ->assertJsonPath('affected', 2);

        $this->assertSame(1, Subject::query()->count());
        $this->assertModelExists($subjects->last());

        $this->postJson('/api/admin/subjects/bulk', [
            'ids' => [999999],
            'action' => 'delete',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.0']);

        $this->assertSame(1, Subject::query()->count());
    }
}
