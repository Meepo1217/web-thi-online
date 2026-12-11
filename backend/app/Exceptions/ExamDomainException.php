<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamDomainException extends Exception implements ShouldntReport
{
    /**
     * Create a new exam domain exception instance.
     *
     * @param  array<string, mixed>  $contextData
     */
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly int $statusCode = 409,
        public readonly array $contextData = [],
    ) {
        parent::__construct($message);
    }

    /**
     * Render the exception into an HTTP JSON response for API requests.
     */
    public function render(Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        $payload = [
            'status' => 'error',
            'error_code' => $this->errorCode,
            'message' => $this->getMessage(),
        ];

        if ($this->contextData !== []) {
            $payload['data'] = $this->contextData;
        }

        return response()->json($payload, $this->statusCode);
    }
}
