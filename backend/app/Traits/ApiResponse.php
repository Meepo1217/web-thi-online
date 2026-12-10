<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponse
{
    protected function successResponse(
        mixed $data = null,
        string $message = 'Thành công.',
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function createdResponse(
        mixed $data = null,
        string $message = 'Tạo mới thành công.'
    ): JsonResponse {
        return $this->successResponse($data, $message, 201);
    }

    protected function paginatedResponse(
        LengthAwarePaginator|AnonymousResourceCollection $paginator,
        string $message = 'Lấy danh sách thành công.'
    ): JsonResponse {
        $resource = $paginator instanceof AnonymousResourceCollection
            ? $paginator->resource
            : $paginator;

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $paginator instanceof AnonymousResourceCollection
                ? $paginator->resolve()
                : $paginator->items(),
            'meta' => [
                'current_page' => $resource->currentPage(),
                'last_page' => $resource->lastPage(),
                'per_page' => $resource->perPage(),
                'total' => $resource->total(),
            ],
        ], 200);
    }

    protected function errorResponse(
        string $message = 'Đã xảy ra lỗi.',
        int $status = 400,
        mixed $errors = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
