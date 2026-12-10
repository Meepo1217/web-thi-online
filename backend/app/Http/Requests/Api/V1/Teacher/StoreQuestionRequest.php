<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\QuestionDifficulty;
use App\Models\Chapter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuestionRequest extends FormRequest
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
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'content' => ['required', 'string'],
            'difficulty' => ['required', 'string', Rule::enum(QuestionDifficulty::class)],
            'image' => ['nullable', 'string', 'max:255'],
            'explanation' => ['nullable', 'string'],
            'status' => ['nullable', 'string', Rule::in(['active', 'draft', 'archived'])],
            'answers' => ['required', 'array', 'size:4'],
            'answers.*.content' => ['required', 'string'],
            'answers.*.is_correct' => ['required', 'boolean'],
            'answers.*.order' => ['nullable', 'integer', 'min:1', 'max:4'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->hasAny(['subject_id', 'chapter_id']) && $this->filled('chapter_id')) {
                    $belongsToSubject = Chapter::query()
                        ->where('id', $this->integer('chapter_id'))
                        ->where('subject_id', $this->integer('subject_id'))
                        ->exists();

                    if (! $belongsToSubject) {
                        $validator->errors()->add('chapter_id', 'Chương được chọn không thuộc môn học này.');
                    }
                }

                if (! $validator->errors()->has('answers')) {
                    $answers = $this->input('answers', []);
                    $correctCount = collect($answers)->filter(fn ($item): bool => (bool) ($item['is_correct'] ?? false))->count();

                    if ($correctCount !== 1) {
                        $validator->errors()->add('answers', 'Câu hỏi trắc nghiệm phải có đúng 1 đáp án đúng trong 4 đáp án.');
                    }
                }
            },
        ];
    }
}
