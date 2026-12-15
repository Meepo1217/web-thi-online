<?php

namespace App\Services;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamStatus;
use App\Enums\LateSubmitPolicy;
use App\Enums\ViolationPenaltyMode;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ExamSessionService extends BaseService
{
    public function __construct(
        private readonly GradingService $gradingService
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(User $actor, array $filters = []): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);
        $search = trim((string) ($filters['search'] ?? ''));

        return ExamSession::query()
            ->visibleTo($actor)
            ->with(['exam.subject:id,code,name', 'creator:id,name,email'])
            ->withCount([
                'results',
                'results as in_progress_count' => fn ($q) => $q->where('status', ExamResultStatus::InProgress->value),
                'results as submitted_count' => fn ($q) => $q->whereIn('status', [
                    ExamResultStatus::Submitted->value,
                    ExamResultStatus::AutoSubmitted->value,
                    ExamResultStatus::Graded->value,
                    ExamResultStatus::Disqualified->value,
                ]),
            ])
            ->when(
                $this->isAdmin($actor) && isset($filters['created_by']) && $filters['created_by'] !== '',
                fn ($q) => $q->where('created_by', (int) $filters['created_by'])
            )
            ->when(isset($filters['status']) && $filters['status'] !== '', fn ($q) => $q->where('status', (string) $filters['status']))
            ->when(isset($filters['session_type']) && $filters['session_type'] !== '', fn ($q) => $q->where('session_type', (string) $filters['session_type']))
            ->when(isset($filters['exam_id']) && $filters['exam_id'] !== '', fn ($q) => $q->where('exam_id', (int) $filters['exam_id']))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->whereLike('title', "%{$search}%")
                        ->orWhereLike('room', "%{$search}%")
                        ->orWhereLike('department', "%{$search}%")
                        ->orWhereLike('access_code', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    public function getDetail(ExamSession $session): ExamSession
    {
        return $session
            ->load(['exam.subject:id,code,name', 'creator:id,name,email'])
            ->loadCount([
                'results',
                'results as in_progress_count' => fn ($q) => $q->where('status', ExamResultStatus::InProgress->value),
                'results as submitted_count' => fn ($q) => $q->whereIn('status', [
                    ExamResultStatus::Submitted->value,
                    ExamResultStatus::AutoSubmitted->value,
                    ExamResultStatus::Graded->value,
                    ExamResultStatus::Disqualified->value,
                ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): ExamSession
    {
        $exam = Exam::query()->findOrFail((int) $data['exam_id']);

        if (! $this->isAdmin($actor) && $exam->created_by !== $actor->id) {
            throw ValidationException::withMessages([
                'exam_id' => ['Bạn chỉ được tạo ca thi từ đề thi do chính mình quản lý.'],
            ]);
        }

        if ($exam->total_questions <= 0 && ! $exam->examQuestions()->exists()) {
            throw ValidationException::withMessages([
                'exam_id' => ['Đề thi đã chọn chưa có câu hỏi nào. Vui lòng thêm câu hỏi vào đề trước khi mở ca thi.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $exam, $data): ExamSession {
            $accessCode = isset($data['access_code']) && trim((string) $data['access_code']) !== ''
                ? strtoupper(trim((string) $data['access_code']))
                : null;

            $room = isset($data['room']) && trim((string) $data['room']) !== ''
                ? strtoupper(trim((string) $data['room']))
                : $this->generateUniqueRoomCode();

            $startTime = isset($data['start_time']) && $data['start_time'] !== '' ? Carbon::parse($data['start_time']) : now();
            $endTime = isset($data['end_time']) && $data['end_time'] !== '' ? Carbon::parse($data['end_time']) : null;

            $status = (string) ($data['status'] ?? $this->resolveInitialStatus($startTime, $endTime));

            // Nếu ca thi được xuất bản ngay từ đề đang ở bản nháp -> tự xuất bản đề thi để thí sinh có thể thi
            if ($status !== ExamSessionStatus::Draft->value && $exam->status === ExamStatus::Draft->value) {
                $exam->update(['status' => ExamStatus::Published->value]);
            }

            $sessionType = (string) ($data['session_type'] ?? 'official');
            $visibility = (string) ($data['visibility'] ?? ($sessionType === 'official' ? 'pin' : 'public'));

            $session = ExamSession::create([
                'exam_id' => $exam->id,
                'created_by' => $actor->id,
                'title' => trim((string) $data['title']),
                'room' => $room,
                'department' => isset($data['department']) && trim((string) $data['department']) !== '' ? trim((string) $data['department']) : null,
                'session_type' => $sessionType,
                'visibility' => $visibility,
                'access_code' => $accessCode,
                'duration' => (int) ($data['duration'] ?? $exam->duration ?? 45),
                'is_unlimited_time' => (bool) ($data['is_unlimited_time'] ?? false),
                'start_time' => $startTime,
                'end_time' => $endTime,
                'max_attempts' => (int) ($data['max_attempts'] ?? 1),
                'shuffle_questions' => (bool) ($data['shuffle_questions'] ?? true),
                'shuffle_answers' => (bool) ($data['shuffle_answers'] ?? true),
                'full_screen_lock' => (bool) ($data['full_screen_lock'] ?? true),
                'block_tab_switch' => (bool) ($data['block_tab_switch'] ?? true),
                'max_violations' => (int) ($data['max_violations'] ?? 5),
                'auto_submit_on_violation' => (bool) ($data['auto_submit_on_violation'] ?? true),
                'late_submit_policy' => (string) ($data['late_submit_policy'] ?? LateSubmitPolicy::AutoSubmit->value),
                'violation_penalty_mode' => (string) ($data['violation_penalty_mode'] ?? ViolationPenaltyMode::Proportional->value),
                'score_publish_rule' => (string) ($data['score_publish_rule'] ?? 'after_session'),
                'allow_review_questions' => (bool) ($data['allow_review_questions'] ?? true),
                'allow_review_solutions' => (bool) ($data['allow_review_solutions'] ?? true),
                'status' => $status,
            ]);

            return $this->getDetail($session);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, ExamSession $session, array $data): ExamSession
    {
        if (isset($data['exam_id']) && (int) $data['exam_id'] !== $session->exam_id) {
            if ($session->results()->exists()) {
                throw ValidationException::withMessages([
                    'exam_id' => ['Không thể đổi đề thi của ca thi đã có thí sinh tham gia.'],
                ]);
            }

            $exam = Exam::query()->findOrFail((int) $data['exam_id']);
            if (! $this->isAdmin($actor) && $exam->created_by !== $actor->id) {
                throw ValidationException::withMessages([
                    'exam_id' => ['Bạn chỉ được gán đề thi do chính mình quản lý.'],
                ]);
            }
        }

        return DB::transaction(function () use ($session, $data): ExamSession {
            if (isset($data['title'])) {
                $data['title'] = trim((string) $data['title']);
            }
            if (isset($data['access_code']) && trim((string) $data['access_code']) !== '') {
                $data['access_code'] = strtoupper(trim((string) $data['access_code']));
            }

            $session->update($data);

            return $this->getDetail($session->fresh());
        });
    }

    /**
     * Gia hạn thêm thời gian làm bài cho toàn ca thi.
     */
    public function extendTime(ExamSession $session, int $extraMinutes): ExamSession
    {
        if (in_array($session->status, [ExamSessionStatus::Ended->value, ExamSessionStatus::Cancelled->value], true)) {
            throw ValidationException::withMessages([
                'session' => ['Không thể gia hạn cho ca thi đã kết thúc hoặc đã hủy.'],
            ]);
        }

        return DB::transaction(function () use ($session, $extraMinutes): ExamSession {
            $newDuration = (int) $session->duration + $extraMinutes;
            $newEndTime = $session->end_time
                ? $session->end_time->copy()->addMinutes($extraMinutes)
                : now()->addMinutes($extraMinutes);

            $session->update([
                'duration' => $newDuration,
                'end_time' => $newEndTime,
            ]);

            return $this->getDetail($session->fresh());
        });
    }

    /**
     * Kết thúc ca thi sớm & tự động thu bài toàn bộ thí sinh đang làm dở.
     *
     * @return array{session: ExamSession, auto_submitted_count: int}
     */
    public function forceEnd(ExamSession $session): array
    {
        return DB::transaction(function () use ($session): array {
            $session->update([
                'status' => ExamSessionStatus::Ended->value,
                'end_time' => now(),
            ]);

            $isLate = $session->end_time !== null && now()->gt($session->end_time);

            $inProgress = $session->results()
                ->where('status', ExamResultStatus::InProgress->value)
                ->get();

            foreach ($inProgress as $result) {
                $this->gradingService->gradeResult($result, [
                    'status' => ExamResultStatus::AutoSubmitted->value,
                    'is_late_auto_submit' => $isLate,
                ]);
            }

            return [
                'session' => $this->getDetail($session->fresh()),
                'auto_submitted_count' => $inProgress->count(),
            ];
        });
    }

    public function delete(ExamSession $session): void
    {
        if ($session->results()->exists()) {
            throw ValidationException::withMessages([
                'session' => ['Không thể xóa ca thi vì đã có bài làm của thí sinh.'],
            ]);
        }

        DB::transaction(function () use ($session): void {
            $session->delete();
        });
    }

    private function resolveInitialStatus(Carbon $startTime, ?Carbon $endTime): string
    {
        if ($endTime !== null && now()->greaterThanOrEqualTo($endTime)) {
            return ExamSessionStatus::Ended->value;
        }

        if (now()->greaterThanOrEqualTo($startTime)) {
            return ExamSessionStatus::Ongoing->value;
        }

        return ExamSessionStatus::Scheduled->value;
    }

    private function generateUniqueRoomCode(): string
    {
        do {
            $room = 'PH-'.strtoupper(Str::random(6));
        } while (ExamSession::query()->where('room', $room)->exists());

        return $room;
    }

    private function generateUniqueAccessCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (ExamSession::query()->where('access_code', $code)->exists());

        return $code;
    }
}
