<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Services\TemplateDocumentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TemplateController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TemplateDocumentService $templateDocumentService
    ) {}

    public function download(string $type, string $format): BinaryFileResponse|JsonResponse
    {
        $normalizedType = strtolower(trim($type));
        $normalizedFormat = strtolower(trim($format));

        if (! $this->templateDocumentService->supports($normalizedType, $normalizedFormat)) {
            return $this->errorResponse(
                'Không tìm thấy biểu mẫu phù hợp. Hỗ trợ: questions/exam với định dạng xlsx hoặc docx.',
                404
            );
        }

        $file = $this->templateDocumentService->ensureTemplateFile($normalizedType, $normalizedFormat);

        return response()->download($file['path'], $file['filename'], [
            'Content-Type' => $file['mime'],
        ]);
    }
}
