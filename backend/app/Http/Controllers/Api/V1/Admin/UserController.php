<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    /**
     * Display a paginated listing of users with filters and KPI stats.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'string', Rule::in(['all', 'super-admin', 'admin', 'teacher', 'student'])],
            'status' => ['sometimes', 'string', Rule::in(['all', 'active', 'banned', 'pending'])],
            'sort' => ['sometimes', 'string', Rule::in(['latest', 'oldest', 'name'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $result = $this->userService->listUsers($filters);
        $paginator = $result['paginator'];

        return response()->json([
            'status' => 'success',
            'data' => AdminUserResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'kpi' => $result['kpi'],
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated(),
            $request->file('avatar')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo tài khoản thành công.',
            'data' => new AdminUserResource($user),
        ], 201);
    }

    /**
     * Display the specified user.
     */
    public function show(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        return response()->json([
            'status' => 'success',
            'data' => new AdminUserResource($user),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->updateUser(
            $id,
            $request->validated(),
            $request->file('avatar')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật tài khoản thành công.',
            'data' => new AdminUserResource($user),
        ]);
    }

    /**
     * Toggle or update a user's status (active/banned/pending).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['active', 'banned', 'pending'])],
        ]);

        $user = $this->userService->toggleStatus($id, $validated['status'] ?? null);
        $statusValue = $user->status instanceof \BackedEnum ? $user->status->value : $user->status;

        return response()->json([
            'status' => 'success',
            'message' => $statusValue === 'banned'
                ? 'Đã khóa tài khoản thành công.'
                : 'Đã cập nhật trạng thái tài khoản thành công.',
            'data' => new AdminUserResource($user),
        ]);
    }

    /**
     * Perform bulk action (lock, unlock, delete) on selected users.
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
            'action' => ['required', 'string', Rule::in(['lock', 'unlock', 'delete'])],
        ]);

        $affected = $this->userService->bulkAction($validated['ids'], $validated['action']);

        return response()->json([
            'status' => 'success',
            'message' => "Đã xử lý {$affected} tài khoản.",
            'affected' => $affected,
        ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->userService->deleteUser($id);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa tài khoản thành công.',
        ]);
    }
}
