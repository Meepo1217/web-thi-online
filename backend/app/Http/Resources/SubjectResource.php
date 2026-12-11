<?php

namespace App\Http\Resources;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Subject
 */
class SubjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $createdAt = $this->created_at;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'created_by' => $this->created_by,
            'created_by_name' => $this->createdBy?->name,
            'owner' => $this->createdBy?->name,
            'owner_email' => $this->createdBy?->email,
            'created_at' => $createdAt?->toISOString(),
            'createdAt' => $createdAt?->format('d/m/Y'),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
