<?php

namespace Database\Seeders;

use App\Enums\ExamResultStatus;
use App\Enums\ExamSessionStatus;
use App\Enums\ExamStatus;
use App\Enums\QuestionDifficulty;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamCriterion;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\ExamViolation;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed dữ liệu test đầy đủ cho toàn bộ 13 bảng bằng Faker (~15 bulk queries cho Supabase).
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $hashedPassword = Hash::make('123456');

            // 1. Tài khoản cố định (Admin & Giảng viên)
            User::updateOrCreate(
                ['email' => 'admin@eduquiz.vn'],
                [
                    'name' => 'Quản trị viên Hệ thống',
                    'password' => $hashedPassword,
                    'role' => UserRole::Admin->value,
                    'status' => UserStatus::Active->value,
                    'student_code' => null,
                ]
            );

            $teacher = User::updateOrCreate(
                ['email' => 'gv.nguyenan@eduquiz.vn'],
                [
                    'name' => 'ThS. Nguyễn Văn An',
                    'password' => $hashedPassword,
                    'role' => UserRole::Teacher->value,
                    'status' => UserStatus::Active->value,
                    'student_code' => null,
                ]
            );

            // 2. Bulk insert 12 sinh viên ngẫu nhiên
            $studentEmails = [];
            $studentRows = [];
            for ($i = 0; $i < 12; $i++) {
                $email = fake()->unique()->safeEmail();
                $studentEmails[] = $email;
                $studentRows[] = [
                    'name' => fake()->name(),
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => UserRole::Student->value,
                    'student_code' => 'SV'.fake()->unique()->numerify('########'),
                    'phone' => fake()->numerify('09########'),
                    'avatar' => null,
                    'gender' => fake()->randomElement(['male', 'female', 'other']),
                    'status' => UserStatus::Active->value,
                    'email_verified_at' => $now,
                    'remember_token' => Str::random(10),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            User::insert($studentRows);
            $students = User::query()->whereIn('email', $studentEmails)->get();

            // 3. Bulk insert 5 môn học
            $subjectCodes = [];
            $subjectRows = [];
            for ($i = 0; $i < 5; $i++) {
                $code = strtoupper(fake()->unique()->bothify('SUB###'));
                $subjectCodes[] = $code;
                $subjectRows[] = [
                    'code' => $code,
                    'name' => ucfirst(fake()->words(3, true)),
                    'description' => fake()->sentence(12),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Subject::insert($subjectRows);
            $subjects = Subject::query()->whereIn('code', $subjectCodes)->orderBy('id')->get();

            // 4. Bulk insert 20 chương (4 chương / môn)
            $chapterRows = [];
            foreach ($subjects as $subject) {
                foreach (range(1, 4) as $order) {
                    $chapterRows[] = [
                        'subject_id' => $subject->id,
                        'name' => "Chương {$order}: ".fake()->words(4, true),
                        'order' => $order,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            Chapter::insert($chapterRows);
            $chaptersBySubject = Chapter::query()
                ->whereIn('subject_id', $subjects->pluck('id'))
                ->orderBy('order')
                ->get()
                ->groupBy('subject_id');

            // 5. Bulk insert 120 câu hỏi (6 câu / chương: 2 easy, 2 medium, 2 hard)
            $difficulties = [
                QuestionDifficulty::Easy->value,
                QuestionDifficulty::Medium->value,
                QuestionDifficulty::Hard->value,
            ];
            $questionRows = [];
            foreach ($subjects as $subject) {
                foreach ($chaptersBySubject->get($subject->id, collect()) as $chapter) {
                    foreach ($difficulties as $difficulty) {
                        for ($k = 0; $k < 2; $k++) {
                            $questionRows[] = [
                                'subject_id' => $subject->id,
                                'chapter_id' => $chapter->id,
                                'content' => rtrim(fake()->sentence(12), '.').'?',
                                'type' => 'single_choice',
                                'difficulty' => $difficulty,
                                'image' => null,
                                'explanation' => fake()->sentence(15),
                                'created_by' => $teacher->id,
                                'status' => 'active',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }
            Question::insert($questionRows);
            $questions = Question::query()
                ->whereIn('subject_id', $subjects->pluck('id'))
                ->orderBy('id')
                ->get();
            $questionsBySubject = $questions->groupBy('subject_id');

            // 6. Bulk insert 480 đáp án (đúng 4 đáp án / câu, 1 đáp án đúng)
            $answerRows = [];
            foreach ($questions as $question) {
                $correctOrder = fake()->numberBetween(1, 4);
                foreach (range(1, 4) as $ansOrder) {
                    $answerRows[] = [
                        'question_id' => $question->id,
                        'content' => fake()->sentence(6),
                        'is_correct' => $ansOrder === $correctOrder,
                        'order' => $ansOrder,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($answerRows, 240) as $chunk) {
                Answer::insert($chunk);
            }
            $answersByQuestion = Answer::query()
                ->whereIn('question_id', $questions->pluck('id'))
                ->orderBy('order')
                ->get()
                ->groupBy('question_id');

            // 7. Bulk insert 10 đề thi (2 đề / môn: 1 published, 1 draft)
            $examCodes = [];
            $examRows = [];
            foreach ($subjects as $subject) {
                $pubCode = strtoupper(fake()->unique()->bothify('EX-??-####'));
                $draftCode = strtoupper(fake()->unique()->bothify('EX-??-####'));
                $examCodes[] = $pubCode;
                $examCodes[] = $draftCode;

                $examRows[] = [
                    'subject_id' => $subject->id,
                    'code' => $pubCode,
                    'title' => "Đề thi chính thức - {$subject->name}",
                    'description' => fake()->sentence(12),
                    'duration' => 45,
                    'total_questions' => 10,
                    'pass_score' => 5.00,
                    'shuffle_questions' => true,
                    'shuffle_answers' => true,
                    'status' => ExamStatus::Published->value,
                    'created_by' => $teacher->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $examRows[] = [
                    'subject_id' => $subject->id,
                    'code' => $draftCode,
                    'title' => "Đề ôn tập (Nháp) - {$subject->name}",
                    'description' => fake()->sentence(12),
                    'duration' => 30,
                    'total_questions' => 6,
                    'pass_score' => 5.00,
                    'shuffle_questions' => true,
                    'shuffle_answers' => false,
                    'status' => ExamStatus::Draft->value,
                    'created_by' => $teacher->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            Exam::insert($examRows);
            $exams = Exam::query()->whereIn('code', $examCodes)->orderBy('id')->get();
            $publishedExams = $exams->where('status', ExamStatus::Published->value)->values();

            // 8. Bulk insert exam_questions & exam_criteria
            $examQuestionRows = [];
            $criteriaRows = [];
            $examQuestionListByExam = [];

            foreach ($exams as $exam) {
                $subjectQuestions = $questionsBySubject->get($exam->subject_id, collect());
                $takeCount = $exam->status === ExamStatus::Published->value ? 10 : 6;
                $picked = $subjectQuestions->shuffle()->take($takeCount)->values();
                $examQuestionListByExam[$exam->id] = $picked;

                foreach ($picked as $idx => $question) {
                    $examQuestionRows[] = [
                        'exam_id' => $exam->id,
                        'question_id' => $question->id,
                        'score' => 1.00,
                        'order' => $idx + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($exam->status === ExamStatus::Published->value) {
                    $subjectChapters = $chaptersBySubject->get($exam->subject_id, collect())->values();
                    foreach ($difficulties as $idx => $difficulty) {
                        $criteriaRows[] = [
                            'exam_id' => $exam->id,
                            'chapter_id' => $subjectChapters[$idx % max(1, $subjectChapters->count())]->id ?? null,
                            'difficulty' => $difficulty,
                            'quantity' => 2,
                            'score_per_question' => 1.00,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }
            ExamQuestion::insert($examQuestionRows);
            ExamCriterion::insert($criteriaRows);

            // 9. Bulk insert 4 ca thi (2 ended, 1 ongoing, 1 scheduled)
            $sessionConfigs = [
                ['exam' => $publishedExams[0], 'status' => ExamSessionStatus::Ended->value, 'title' => 'Ca 1 - Kiểm tra giữa kỳ', 'room' => 'HA5 - P.302'],
                ['exam' => $publishedExams[1], 'status' => ExamSessionStatus::Ended->value, 'title' => 'Ca 2 - Thi kết thúc học phần', 'room' => 'HA6 - P.305'],
                ['exam' => $publishedExams[2], 'status' => ExamSessionStatus::Ongoing->value, 'title' => 'Ca 3 - Đang diễn ra trực tuyến', 'room' => 'A1 - P.201'],
                ['exam' => $publishedExams[3], 'status' => ExamSessionStatus::Scheduled->value, 'title' => 'Ca 4 - Lịch thi tuần tới', 'room' => 'B2 - P.404'],
            ];

            $sessionAccessCodes = [];
            $sessionRows = [];
            foreach ($sessionConfigs as $config) {
                /** @var Exam $exam */
                $exam = $config['exam'];
                $status = $config['status'];
                $pin = fake()->unique()->numerify('######');
                $sessionAccessCodes[] = $pin;

                $startTime = match ($status) {
                    ExamSessionStatus::Ended->value => now()->subDays(fake()->numberBetween(1, 5)),
                    ExamSessionStatus::Ongoing->value => now()->subMinutes(15),
                    default => now()->addDays(2),
                };

                $sessionRows[] = [
                    'exam_id' => $exam->id,
                    'created_by' => $teacher->id,
                    'title' => $config['title'],
                    'room' => $config['room'],
                    'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
                    'session_type' => 'official',
                    'visibility' => 'private',
                    'access_code' => $pin,
                    'duration' => $exam->duration,
                    'is_unlimited_time' => false,
                    'start_time' => $startTime,
                    'end_time' => (clone $startTime)->addMinutes($exam->duration + 30),
                    'max_attempts' => 1,
                    'shuffle_questions' => true,
                    'shuffle_answers' => true,
                    'full_screen_lock' => true,
                    'block_tab_switch' => true,
                    'max_violations' => 3,
                    'auto_submit_on_violation' => true,
                    'score_publish_rule' => 'after_session',
                    'allow_review_questions' => true,
                    'allow_review_solutions' => true,
                    'status' => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            ExamSession::insert($sessionRows);
            $sessions = ExamSession::query()->whereIn('access_code', $sessionAccessCodes)->orderBy('id')->get();

            // 10. Bulk insert exam_results, exam_result_questions, student_answers & exam_violations
            $resultRows = [];
            $resultMeta = [];

            foreach ($sessions as $session) {
                if ($session->status === ExamSessionStatus::Scheduled->value) {
                    continue;
                }

                $participants = $students->shuffle()->take(6);
                foreach ($participants as $student) {
                    $isInProgress = $session->status === ExamSessionStatus::Ongoing->value && fake()->boolean(50);
                    $violationCount = fake()->boolean(40) ? fake()->numberBetween(1, 3) : 0;
                    $isAutoSubmitted = ! $isInProgress && $violationCount >= 3;

                    $resultStatus = $isInProgress
                        ? ExamResultStatus::InProgress->value
                        : ($isAutoSubmitted ? ExamResultStatus::AutoSubmitted->value : ExamResultStatus::Submitted->value);

                    $startedAt = (clone $session->start_time)->addMinutes(fake()->numberBetween(0, 5));
                    $submittedAt = $isInProgress
                        ? null
                        : (clone $startedAt)->addMinutes(fake()->numberBetween(15, (int) $session->duration));

                    $key = $session->id.':'.$student->id;
                    $resultMeta[$key] = [
                        'is_in_progress' => $isInProgress,
                        'violation_count' => $violationCount,
                    ];

                    $resultRows[] = [
                        'exam_session_id' => $session->id,
                        'exam_id' => $session->exam_id,
                        'user_id' => $student->id,
                        'attempt_number' => 1,
                        'score' => null,
                        'status' => $resultStatus,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt,
                        'ip_address' => fake()->ipv4(),
                        'user_agent' => fake()->userAgent(),
                        'violation_count' => $violationCount,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            ExamResult::insert($resultRows);

            $results = ExamResult::query()
                ->whereIn('exam_session_id', $sessions->pluck('id'))
                ->get();

            $resultQuestionsToInsert = [];
            $studentAnswersToInsert = [];
            $violationsToInsert = [];

            foreach ($results as $result) {
                $key = $result->exam_session_id.':'.$result->user_id;
                $isInProgress = $resultMeta[$key]['is_in_progress'] ?? false;
                $violationCount = $resultMeta[$key]['violation_count'] ?? 0;
                $examQuestions = $examQuestionListByExam[$result->exam_id] ?? collect();
                $totalScore = 0.0;

                foreach ($examQuestions as $idx => $question) {
                    $answers = $answersByQuestion->get($question->id, collect());
                    $resultQuestionsToInsert[] = [
                        'exam_result_id' => $result->id,
                        'question_id' => $question->id,
                        'score' => 1.00,
                        'order' => $idx + 1,
                        'shuffled_answer_ids' => json_encode($answers->pluck('id')->shuffle()->values()->all()),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if ($isInProgress && $idx >= 6) {
                        continue;
                    }

                    $roll = fake()->numberBetween(1, 100);
                    if ($roll <= 5 || $answers->isEmpty()) {
                        continue;
                    }

                    $correctAnswer = $answers->firstWhere('is_correct', true);
                    $wrongAnswers = $answers->where('is_correct', false);
                    $chosenAnswer = ($roll <= 80 || $wrongAnswers->isEmpty())
                        ? $correctAnswer
                        : $wrongAnswers->random();

                    $isCorrect = (bool) $chosenAnswer?->is_correct;
                    $earned = $isCorrect ? 1.00 : 0.00;
                    $totalScore += $earned;

                    $studentAnswersToInsert[] = [
                        'exam_result_id' => $result->id,
                        'question_id' => $question->id,
                        'answer_id' => $chosenAnswer?->id,
                        'essay_content' => null,
                        'is_correct' => $isCorrect,
                        'score_earned' => $earned,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! $isInProgress) {
                    ExamResult::where('id', $result->id)->update(['score' => round($totalScore, 2)]);
                }

                for ($v = 0; $v < $violationCount; $v++) {
                    $vData = ExamViolation::factory()->raw([
                        'exam_result_id' => $result->id,
                    ]);
                    $violationsToInsert[] = [
                        ...$vData,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($resultQuestionsToInsert, 200) as $chunk) {
                ExamResultQuestion::insert($chunk);
            }
            foreach (array_chunk($studentAnswersToInsert, 200) as $chunk) {
                StudentAnswer::insert($chunk);
            }
            if ($violationsToInsert !== []) {
                ExamViolation::insert($violationsToInsert);
            }
        });
    }
}
