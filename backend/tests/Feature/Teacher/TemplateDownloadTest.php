<?php

namespace Tests\Feature\Teacher;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use Tests\TestCase;

class TemplateDownloadTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(UserRole $role): User
    {
        $user = User::factory()->create([
            'role' => $role->value,
            'status' => UserStatus::Active->value,
        ]);

        Sanctum::actingAs($user);

        return $user;
    }

    public function test_teacher_can_download_all_default_excel_and_word_templates(): void
    {
        $this->actingAsRole(UserRole::Teacher);

        $cases = [
            ['questions', 'xlsx', 'Mau_Ngan_Hang_Cau_Hoi.xlsx'],
            ['questions', 'docx', 'Mau_Ngan_Hang_Cau_Hoi.docx'],
            ['exam', 'xlsx', 'Mau_De_Thi.xlsx'],
            ['exam', 'docx', 'Mau_De_Thi.docx'],
        ];

        foreach ($cases as [$type, $format, $expectedFilename]) {
            $response = $this->get("/api/v1/teacher/templates/{$type}/{$format}");

            $response->assertOk();
            $response->assertDownload($expectedFilename);

            $filePath = $response->baseResponse->getFile()->getPathname();
            $this->assertFileExists($filePath);
            $this->assertGreaterThan(1000, filesize($filePath));

            if ($format === 'xlsx') {
                $spreadsheet = SpreadsheetIOFactory::load($filePath);
                $this->assertGreaterThanOrEqual(2, $spreadsheet->getSheetCount());
            } else {
                $word = WordIOFactory::load($filePath);
                $this->assertGreaterThanOrEqual(1, count($word->getSections()));
            }
        }
    }

    public function test_student_cannot_download_teacher_templates(): void
    {
        $this->actingAsRole(UserRole::Student);

        $this->getJson('/api/v1/teacher/templates/questions/xlsx')
            ->assertForbidden();
    }

    public function test_unknown_template_type_or_format_returns_404(): void
    {
        $this->actingAsRole(UserRole::Teacher);

        $this->getJson('/api/v1/teacher/templates/unknown/xlsx')
            ->assertNotFound();

        $this->getJson('/api/v1/teacher/templates/questions/pdf')
            ->assertNotFound();
    }
}
