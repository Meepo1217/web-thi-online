/**
 * Tiện ích chuyển đổi dữ liệu bài thi từ Laravel API sang dạng hiển thị cho Cổng Sinh viên.
 */

const AVAILABILITY_LABELS = {
  open: 'Đang mở',
  upcoming: 'Sắp diễn ra',
  closed: 'Đã đóng',
  draft: 'Bản nháp',
};

function pad(value) {
  return String(value).padStart(2, '0');
}

export function formatDate(isoString) {
  if (!isoString) return '--/--/----';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '--/--/----';
  return `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
}

export function formatTime(isoString) {
  if (!isoString) return '--:--';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return '--:--';
  return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function formatDateTime(isoString) {
  if (!isoString) return 'Không giới hạn';
  return `${formatTime(isoString)} ${formatDate(isoString)}`;
}

export function formatDurationSeconds(totalSeconds) {
  const safeSeconds = Math.max(0, Number(totalSeconds) || 0);
  const hours = Math.floor(safeSeconds / 3600);
  const minutes = Math.floor((safeSeconds % 3600) / 60);
  const seconds = safeSeconds % 60;
  return `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
}

export function formatSpentDuration(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0);
  const hours = Math.floor(safe / 3600);
  const minutes = Math.floor((safe % 3600) / 60);
  const seconds = safe % 60;

  if (hours > 0) {
    return `${hours}g ${minutes}p ${seconds}s`;
  }

  return `${minutes}p ${pad(seconds)}s`;
}

/**
 * Chuyển kết quả bài thi đã chấm từ API (/submit hoặc /student/results/{id})
 * sang cấu trúc dùng bởi ExamResultPage.jsx.
 */
export function mapSubmittedResultToView(apiResult, fallbackUser) {
  const reviewQuestions = Array.isArray(apiResult?.questions)
    ? apiResult.questions.map((item, idx) => {
        const scoreNum = Number(item.score ?? 1);
        const earnedNum = Number(item.score_earned ?? 0);
        const pointsLabel =
          item.status === 'correct'
            ? `+${earnedNum.toFixed(2)} ĐIỂM`
            : `${earnedNum.toFixed(2)} / ${scoreNum.toFixed(2)} ĐIỂM`;

        return {
          id: item.order || idx + 1,
          questionId: item.question_id,
          status: item.status || 'skip',
          title: item.content,
          image: item.image || null,
          points: pointsLabel,
          solution: item.explanation || '',
          options: Array.isArray(item.options)
            ? item.options.map((opt) => ({
                id: opt.id,
                key: opt.key,
                text: opt.content,
                isChosen: Boolean(opt.is_chosen),
                isCorrect: Boolean(opt.is_correct),
              }))
            : [],
        };
      })
    : [];

  return {
    isBackendResult: true,
    attemptId: apiResult.attempt_id || apiResult.id,
    examSessionId: apiResult.exam_session_id,
    status: apiResult.status,
    title: apiResult.title,
    roomCode: apiResult.room_code || 'ONLINE',
    examCode: apiResult.exam_code,
    candidateName: apiResult.candidate_name || fallbackUser?.name || 'Sinh viên',
    candidateSBD: apiResult.candidate_code || fallbackUser?.student_code || '---',
    submitTime: apiResult.submitted_at ? formatDateTime(apiResult.submitted_at) : 'Vừa nộp',
    durationTotal: `${apiResult.duration_minutes || 45} phút`,
    timeSpent: formatSpentDuration(apiResult.duration_seconds),
    rawScore: apiResult.raw_score !== null && apiResult.raw_score !== undefined ? Number(apiResult.raw_score).toFixed(2) : null,
    penaltyPercent: Number(apiResult.penalty_percent ?? 0),
    violationCount: Number(apiResult.violation_count ?? 0),
    totalScore: Number(apiResult.score ?? 0).toFixed(1),
    maxScore: Number(apiResult.max_score ?? 10).toFixed(0),
    correctCount: Number(apiResult.correct_count ?? 0),
    wrongCount: Number(apiResult.wrong_count ?? 0),
    skipCount: Number(apiResult.skip_count ?? 0),
    totalQuestions: Number(apiResult.total_questions ?? reviewQuestions.length),
    allowReviewQuestions: Boolean(apiResult.allow_review_questions ?? true),
    allowReviewSolutions: Boolean(apiResult.allow_review_solutions ?? true),
    questions: reviewQuestions,
  };
}

/**
 * Chuyển bài thi từ API (danh sách hoặc chi tiết) sang view model dùng chung cho
 * Dashboard, Chuẩn bị vào thi và Làm bài.
 */
export function buildExamViewModel(apiExam) {
  if (!apiExam) return null;

  const startsAt = apiExam.starts_at;
  const endsAt = apiExam.ends_at;
  const statusTime =
    apiExam.availability_status === 'upcoming' && startsAt
      ? `BẮT ĐẦU: ${formatTime(startsAt)}`
      : startsAt
        ? `BẮT ĐẦU: ${formatTime(startsAt)}`
        : 'MỞ TỰ DO';

  const durationLabel = apiExam.is_unlimited_time
    ? 'Không giới hạn'
    : `${apiExam.duration_minutes} phút`;

  return {
    ...apiExam,
    id: apiExam.id,
    department: apiExam.department || apiExam.subject?.department || 'HỌC PHẦN',
    room: apiExam.room_code || apiExam.room || 'ONLINE',
    roomClass: String(apiExam.room_code || apiExam.room || '').length > 8 ? 'font-md' : '',
    roomCode: apiExam.exam_code,
    statusTime,
    shift: apiExam.shift_label || '',
    title: apiExam.title,
    date: formatDate(startsAt),
    duration: durationLabel,
    questions: `${apiExam.questions_count} câu`,
    mode: apiExam.mode_label,
    school: apiExam.school_name,
    status: AVAILABILITY_LABELS[apiExam.availability_status] || 'Đang mở',
    timeWindow: `${formatDateTime(startsAt)} - ${formatDateTime(endsAt)}`,
    category: apiExam.category,
    authorName: apiExam.author_name,
  };
}

/**
 * Nhãn nút hành động của thẻ bài thi / trang chuẩn bị.
 */
export function resolveExamActionLabel(exam, { forPrep = false } = {}) {
  if (exam?.has_in_progress_attempt) return forPrep ? 'Tiếp tục làm bài' : 'Tiếp tục thi';
  if (exam?.can_start) return forPrep ? 'Vào làm bài' : 'Vào phòng thi';
  return 'Xem thông tin';
}
