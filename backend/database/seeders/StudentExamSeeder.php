<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Chapter;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultQuestion;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;

class StudentExamSeeder extends Seeder
{
    /**
     * Seed realistic subjects, chapters, questions, answers, exam templates, exam sessions, and sample student results.
     */
    public function run(): void
    {
        $this->call(StudentSeeder::class);

        $teacher = User::query()->updateOrCreate(
            ['email' => 'teacher.nam@eduquiz.vn'],
            [
                'name' => 'ThS. Nguyễn Hoàng Nam',
                'password' => '12345678',
                'role' => 'teacher',
                'student_code' => null,
                'status' => 'active',
            ],
        );

        $subjectsData = [
            'IT4010' => [
                'name' => 'Lập trình ứng dụng Web với PHP & Laravel',
                'description' => 'Học phần phát triển ứng dụng web theo kiến trúc MVC, RESTful API, ORM và bảo mật Sanctum.',
                'chapter' => 'Chương 1: Kiến trúc Laravel, Routing & Eloquent ORM',
            ],
            'POL102' => [
                'name' => 'Lịch sử Đảng Cộng sản Việt Nam',
                'description' => 'Học phần cung cấp kiến thức về quá trình ra đời, lãnh đạo cách mạng và đường lối đổi mới của Đảng.',
                'chapter' => 'Chương 1: Sự ra đời của Đảng và đấu tranh giành chính quyền',
            ],
            'IT3090' => [
                'name' => 'Cơ sở dữ liệu nâng cao & Hệ quản trị SQL',
                'description' => 'Học phần tối ưu truy vấn SQL, đánh chỉ mục, giao dịch ACID và thiết kế lược đồ chuẩn hóa.',
                'chapter' => 'Chương 1: Chuẩn hóa dữ liệu & Chỉ mục B-Tree',
            ],
            'EE2050' => [
                'name' => 'Kỹ thuật số và Vi xử lý chuyên ngành',
                'description' => 'Học phần thiết kế mạch logic tổ hợp, mạch tuần tự và lập trình ghép nối vi điều khiển.',
                'chapter' => 'Chương 1: Hệ đếm, Đại số Boole và Cổng Logic',
            ],
            'ENG302' => [
                'name' => 'Tiếng Anh chuyên ngành Công nghệ thông tin 2',
                'description' => 'Học phần phát triển vốn từ vựng kỹ thuật phần mềm, cơ sở dữ liệu và an toàn thông tin.',
                'chapter' => 'Unit 1: Software Engineering & Database Terminology',
            ],
            'IT2010' => [
                'name' => 'Cấu trúc dữ liệu và Giải thuật ứng dụng',
                'description' => 'Học phần phân tích độ phức tạp thuật toán, cây tìm kiếm, đồ thị và quy hoạch động.',
                'chapter' => 'Chương 1: Đánh giá độ phức tạp & Cây tìm kiếm nhị phân',
            ],
        ];

        $subjects = [];
        $chapters = [];
        foreach ($subjectsData as $code => $info) {
            $subject = Subject::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $info['name'],
                    'description' => $info['description'],
                ],
            );

            $chapter = Chapter::query()->updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'order' => 1,
                ],
                [
                    'name' => $info['chapter'],
                ],
            );

            $subjects[$code] = $subject;
            $chapters[$code] = $chapter;
        }

        $now = now();

        $sessionsSpec = [
            [
                'exam_code' => 'EXAM-WEB-01',
                'subject_code' => 'IT4010',
                'title' => 'Lập trình ứng dụng Web với PHP & Laravel',
                'description' => 'Kiểm tra kiến thức kiến trúc MVC mở rộng, Routing, Middleware, Eloquent ORM và xác thực Sanctum.',
                'room' => 'HA6',
                'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
                'session_type' => 'official',
                'duration' => 60,
                'pass_score' => 5.00,
                'max_attempts' => 1,
                'start_time' => $now->copy()->subHours(2),
                'end_time' => $now->copy()->addDays(14),
                'status' => 'published',
                'question_count' => 10,
            ],
            [
                'exam_code' => 'EXAM-POL-02',
                'subject_code' => 'POL102',
                'title' => 'Lịch sử Đảng Cộng sản Việt Nam',
                'description' => 'Đề thi học phần Lịch sử Đảng chuẩn chương trình đào tạo đại học chính quy.',
                'room' => 'P.401 - HA8',
                'department' => 'KHOA LÝ LUẬN CHÍNH TRỊ',
                'session_type' => 'official',
                'duration' => 45,
                'pass_score' => 5.00,
                'max_attempts' => 1,
                'start_time' => $now->copy()->subHour(),
                'end_time' => $now->copy()->addDays(10),
                'status' => 'published',
                'question_count' => 10,
            ],
            [
                'exam_code' => 'EXAM-SQL-03',
                'subject_code' => 'IT3090',
                'title' => 'Cơ sở dữ liệu nâng cao & Hệ quản trị SQL',
                'description' => 'Đánh giá kỹ năng tối ưu truy vấn, chỉ mục, transaction và chuẩn hóa lược đồ quan hệ.',
                'room' => 'HA5 - P.302',
                'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
                'session_type' => 'official',
                'duration' => 90,
                'pass_score' => 5.00,
                'max_attempts' => 1,
                'start_time' => $now->copy()->addDays(2)->setTime(9, 30),
                'end_time' => $now->copy()->addDays(2)->setTime(11, 30),
                'status' => 'published',
                'question_count' => 10,
            ],
            [
                'exam_code' => 'EXAM-EE-04',
                'subject_code' => 'EE2050',
                'title' => 'Kỹ thuật số và Vi xử lý chuyên ngành',
                'description' => 'Kiểm tra định kỳ mạch tổ hợp, mạch tuần tự và kiến trúc vi xử lý.',
                'room' => 'HA4',
                'department' => 'KHOA ĐIỆN - ĐIỆN TỬ',
                'session_type' => 'official',
                'duration' => 60,
                'pass_score' => 5.00,
                'max_attempts' => 1,
                'start_time' => $now->copy()->addDays(4)->setTime(7, 30),
                'end_time' => $now->copy()->addDays(4)->setTime(9, 30),
                'status' => 'published',
                'question_count' => 8,
            ],
            [
                'exam_code' => 'EXAM-ENG-05',
                'subject_code' => 'ENG302',
                'title' => 'Tiếng Anh chuyên ngành Công nghệ thông tin 2',
                'description' => 'Bài thi thử ôn tập thuật ngữ kỹ thuật phần mềm, mạng máy tính và hệ thống thông tin.',
                'room' => 'TIN 4',
                'department' => 'KHOA TIẾNG ANH & NGOẠI NGỮ',
                'session_type' => 'practice',
                'duration' => 45,
                'pass_score' => 5.00,
                'max_attempts' => 10,
                'start_time' => $now->copy()->subDays(3),
                'end_time' => $now->copy()->addDays(30),
                'status' => 'published',
                'question_count' => 10,
            ],
            [
                'exam_code' => 'EXAM-DSA-06',
                'subject_code' => 'IT2010',
                'title' => 'Cấu trúc dữ liệu và Giải thuật ứng dụng',
                'description' => 'Đề kiểm tra độ phức tạp thuật toán, cây tìm kiếm nhị phân, đồ thị và quy hoạch động.',
                'room' => 'HA3',
                'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
                'session_type' => 'official',
                'duration' => 75,
                'pass_score' => 5.00,
                'max_attempts' => 1,
                'start_time' => $now->copy()->subDays(7),
                'end_time' => $now->copy()->addDays(5),
                'status' => 'published',
                'question_count' => 10,
            ],
            [
                'exam_code' => 'EXAM-SQL-TRIAL-07',
                'subject_code' => 'IT3090',
                'title' => 'Thi thử: Tối ưu truy vấn PostgreSQL & Indexing',
                'description' => 'Đề luyện tập nhiều lượt giúp sinh viên ôn tập trước kỳ thi cuối kỳ.',
                'room' => 'LAB-2',
                'department' => 'KHOA CÔNG NGHỆ THÔNG TIN',
                'session_type' => 'practice',
                'duration' => 30,
                'pass_score' => 5.00,
                'max_attempts' => 10,
                'start_time' => $now->copy()->subDay(),
                'end_time' => $now->copy()->addDays(21),
                'status' => 'published',
                'question_count' => 8,
            ],
        ];

        $seededSessions = [];
        $seededExamQuestions = [];

        foreach ($sessionsSpec as $spec) {
            $subject = $subjects[$spec['subject_code']];
            $chapter = $chapters[$spec['subject_code']];
            $questionCount = $spec['question_count'];

            $exam = Exam::query()->updateOrCreate(
                ['code' => $spec['exam_code']],
                [
                    'subject_id' => $subject->id,
                    'title' => $spec['title'],
                    'description' => $spec['description'],
                    'duration' => $spec['duration'],
                    'total_questions' => $questionCount,
                    'pass_score' => $spec['pass_score'],
                    'shuffle_questions' => true,
                    'shuffle_answers' => true,
                    'status' => 'published',
                    'created_by' => $teacher->id,
                ],
            );

            $seededExamQuestions[$spec['exam_code']] = $this->seedQuestionsForExam(
                $exam,
                $subject,
                $chapter,
                $teacher,
                $questionCount,
            );

            $session = ExamSession::query()->updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'title' => $spec['title'],
                ],
                [
                    'created_by' => $teacher->id,
                    'room' => $spec['room'],
                    'department' => $spec['department'],
                    'session_type' => $spec['session_type'],
                    'visibility' => 'public',
                    'duration' => $spec['duration'],
                    'is_unlimited_time' => false,
                    'start_time' => $spec['start_time'],
                    'end_time' => $spec['end_time'],
                    'max_attempts' => $spec['max_attempts'],
                    'shuffle_questions' => true,
                    'shuffle_answers' => true,
                    'full_screen_lock' => true,
                    'block_tab_switch' => true,
                    'max_violations' => 3,
                    'auto_submit_on_violation' => $spec['session_type'] === 'official',
                    'score_publish_rule' => 'immediately',
                    'allow_review_questions' => true,
                    'allow_review_solutions' => true,
                    'status' => $spec['status'],
                ],
            );

            $seededSessions[$spec['exam_code']] = $session;
        }

        $activeStudents = User::query()
            ->where('role', 'student')
            ->where('status', 'active')
            ->limit(10)
            ->get();

        foreach ($activeStudents as $student) {
            if (isset($seededSessions['EXAM-DSA-06'])) {
                $this->seedCompletedAttempt(
                    $seededSessions['EXAM-DSA-06'],
                    $student,
                    $seededExamQuestions['EXAM-DSA-06'] ?? [],
                    8,
                    $now->copy()->subDays(2)->subMinutes(42),
                    $now->copy()->subDays(2),
                );
            }

            if (isset($seededSessions['EXAM-ENG-05'])) {
                $this->seedCompletedAttempt(
                    $seededSessions['EXAM-ENG-05'],
                    $student,
                    $seededExamQuestions['EXAM-ENG-05'] ?? [],
                    9,
                    $now->copy()->subDay()->subMinutes(32),
                    $now->copy()->subDay(),
                );
            }
        }
    }

    /**
     * Create idempotent sample questions and answer options and attach them to the given exam.
     *
     * @return array<int, array{question: Question, score: float, answers: array<int, Answer>}>
     */
    private function seedQuestionsForExam(
        Exam $exam,
        Subject $subject,
        Chapter $chapter,
        User $teacher,
        int $count,
    ): array {
        $scorePerQuestion = round(10 / max(1, $count), 2);
        $pivotPayload = [];
        $questionDetails = [];

        for ($index = 1; $index <= $count; $index++) {
            $difficulty = match (true) {
                $index % 4 === 0 => 'hard',
                $index % 2 === 0 => 'medium',
                default => 'easy',
            };

            $content = sprintf(
                '[%s - Câu %02d] Theo nội dung học phần %s, phương án nào sau đây mô tả đúng nhất kiến thức trọng tâm mục %d?',
                (string) $exam->code,
                $index,
                $subject->name,
                $index,
            );

            $question = Question::query()->updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'content' => $content,
                ],
                [
                    'chapter_id' => $chapter->id,
                    'type' => 'single_choice',
                    'difficulty' => $difficulty,
                    'explanation' => "Đáp án đúng phản ánh đúng chuẩn kiến thức mục {$index} của đề {$exam->code}.",
                    'created_by' => $teacher->id,
                    'status' => 'active',
                ],
            );

            $options = [
                ['order' => 1, 'text' => "Phương án chuẩn xác của nội dung {$index} ({$exam->code})", 'correct' => true],
                ['order' => 2, 'text' => "Phương án gây nhiễu thứ nhất cho câu {$index}", 'correct' => false],
                ['order' => 3, 'text' => "Phương án gây nhiễu thứ hai cho câu {$index}", 'correct' => false],
                ['order' => 4, 'text' => "Phương án gây nhiễu thứ ba cho câu {$index}", 'correct' => false],
            ];

            $answers = [];
            foreach ($options as $opt) {
                $answers[$opt['order']] = Answer::query()->updateOrCreate(
                    [
                        'question_id' => $question->id,
                        'order' => $opt['order'],
                    ],
                    [
                        'content' => $opt['text'],
                        'is_correct' => $opt['correct'],
                    ],
                );
            }

            $pivotPayload[$question->id] = [
                'order' => $index,
                'score' => $scorePerQuestion,
            ];

            $questionDetails[] = [
                'question' => $question,
                'score' => $scorePerQuestion,
                'answers' => $answers,
            ];
        }

        $exam->questions()->sync($pivotPayload);

        return $questionDetails;
    }

    /**
     * Create an idempotent completed student exam result with question snapshots and answers.
     *
     * @param  array<int, array{question: Question, score: float, answers: array<int, Answer>}>  $questionDetails
     */
    private function seedCompletedAttempt(
        ExamSession $session,
        User $student,
        array $questionDetails,
        int $correctTarget,
        CarbonInterface $startedAt,
        CarbonInterface $submittedAt,
    ): void {
        $totalQuestions = max(1, count($questionDetails));
        $score = round(($correctTarget / $totalQuestions) * 10, 2);

        $result = ExamResult::query()->firstOrCreate(
            [
                'exam_session_id' => $session->id,
                'user_id' => $student->id,
                'attempt_number' => 1,
            ],
            [
                'exam_id' => $session->exam_id,
                'score' => $score,
                'status' => 'submitted',
                'started_at' => $startedAt,
                'submitted_at' => $submittedAt,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeded Student Browser',
                'violation_count' => 0,
            ],
        );

        if (! $result->wasRecentlyCreated) {
            return;
        }

        foreach ($questionDetails as $idx => $detail) {
            $question = $detail['question'];
            $answers = $detail['answers'];
            $answerIds = array_map(fn (Answer $answer): int => $answer->id, array_values($answers));

            ExamResultQuestion::query()->create([
                'exam_result_id' => $result->id,
                'question_id' => $question->id,
                'score' => $detail['score'],
                'order' => $idx + 1,
                'shuffled_answer_ids' => $answerIds,
            ]);

            $isCorrect = $idx < $correctTarget;
            $chosenAnswer = $isCorrect ? ($answers[1] ?? null) : ($answers[2] ?? null);

            StudentAnswer::query()->create([
                'exam_result_id' => $result->id,
                'question_id' => $question->id,
                'answer_id' => $chosenAnswer?->id,
                'is_correct' => $isCorrect,
                'score_earned' => $isCorrect ? $detail['score'] : 0.0,
            ]);
        }
    }
}
