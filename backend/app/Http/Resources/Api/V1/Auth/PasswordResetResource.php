<?php

namespace App\Http\Resources\Api\V1\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PasswordResetResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'email' => $this->resource['email'] ?? null,
            'status' => $this->resource['status'] ?? 'success',
            'message' => $this->resource['message'] ?? null,
        ];
    }
}
