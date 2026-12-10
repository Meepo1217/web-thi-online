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
