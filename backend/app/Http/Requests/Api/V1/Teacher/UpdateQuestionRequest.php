<?php

namespace App\Http\Requests\Api\V1\Teacher;

use App\Enums\QuestionDifficulty;
use App\Models\Chapter;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateQuestionRequest extends FormRequest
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
            'subject_id' => ['sometimes', 'required', 'integer', 'exists:subjects,id'],
            'chapter_id' => ['nullable', 'integer', 'exists:chapters,id'],
            'content' => ['sometimes', 'required', 'string'],
            'difficulty' => ['sometimes', 'required', 'string', Rule::enum(QuestionDifficulty::class)],
            'image' => ['nullable', 'string', 'max:255'],
            'explanation' => ['nullable', 'string'],
            'status' => ['sometimes', 'required', 'string', Rule::in(['active', 'draft', 'archived'])],
            'answers' => ['sometimes', 'required', 'array', 'size:4'],
            'answers.*.content' => ['required_with:answers', 'string'],
            'answers.*.is_correct' => ['required_with:answers', 'boolean'],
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
                /** @var Question $question */
                $question = $this->route('question');

                if (! $validator->errors()->hasAny(['subject_id', 'chapter_id'])) {
                    $subjectId = $this->has('subject_id') ? $this->integer('subject_id') : $question->subject_id;
                    $chapterId = $this->has('chapter_id') ? $this->input('chapter_id') : $question->chapter_id;

                    if ($chapterId !== null) {
                        $belongsToSubject = Chapter::query()
                            ->where('id', (int) $chapterId)
                            ->where('subject_id', $subjectId)
                            ->exists();

                        if (! $belongsToSubject) {
                            $validator->errors()->add('chapter_id', 'Chương được chọn không thuộc môn học này.');
                        }
                    }
                }

                if ($this->has('answers') && ! $validator->errors()->has('answers')) {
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
