<?php

namespace App\Console\Commands;

use App\Services\TemplateDocumentService;
use Illuminate\Console\Command;

class GenerateTemplatesCommand extends Command
{
    protected $signature = 'templates:generate';

    protected $description = 'Sinh toàn bộ bộ khung mẫu Excel (.xlsx) và Word (.docx) mặc định vào storage/app/templates';

    public function handle(TemplateDocumentService $templateDocumentService): int
    {
        $generated = $templateDocumentService->generateAll(true);

        foreach ($generated as $item) {
            $this->info("[OK] {$item['filename']} -> {$item['path']}");
        }

        return self::SUCCESS;
    }
}
