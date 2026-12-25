<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemVisitController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'uuid'],
        ]);

        $this->dashboardService->recordVisit($validated['session_id']);

        return response()->json(['status' => 'success'], 202);
    }
}
