<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Subject $subject */
        $subject = $this->route('subject');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('chapters', 'name')->where('subject_id', $subject->id),
            ],
            'order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
