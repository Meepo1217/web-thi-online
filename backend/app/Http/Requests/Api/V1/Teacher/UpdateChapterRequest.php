<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Models\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChapterRequest extends FormRequest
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
        /** @var Chapter $chapter */
        $chapter = $this->route('chapter');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('chapters', 'name')
                    ->where('subject_id', $chapter->subject_id)
                    ->ignore($chapter->id),
            ],
            'order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
