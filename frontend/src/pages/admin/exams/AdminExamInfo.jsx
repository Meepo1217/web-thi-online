import './admin-exams-info.css';

function formatDate(value) {
  if (!value) {
    return '—';
  }

  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('vi-VN');
}

export default function AdminExamInfo({ exam, onBack, onViewExam, onEditExam, onDelete }) {
  const ownerName = exam.owner || exam.created_by_name || 'Không rõ người tạo';
  const ownerInitials = ownerName.split(/\s+/).filter(Boolean).slice(-2).map((part) => part[0]).join('');
  const examYear = exam.created_at ? new Date(exam.created_at).getFullYear() : '';

  return (
    <div className="admin-exam-info">
      <nav className="exam-info-breadcrumb" aria-label="Điều hướng">
        <button type="button" onClick={onBack} aria-label="Quản lý đề thi">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="m3 10 9-7 9 7" /><path d="M5 9v11h14V9M9 20v-6h6v6" />
          </svg>
        </button>
        <span>/</span>
        <button type="button" onClick={onBack}>Thông tin đề thi</button>
        <span>/</span>
        <strong>Kết quả ôn tập</strong>
      </nav>

      <section className="exam-info-hero">
        <div className="exam-info-cover">
          <div className="exam-info-cover-school">
            <strong>NGÂN HÀNG<br />ĐỀ THI</strong>
            <svg width="34" height="27" viewBox="0 0 34 27" fill="none" aria-hidden="true">
              <path d="M2 5.5C8.5 2 13.5 3 17 7v17c-4-4-9-5-15-2V5.5Z" stroke="currentColor" strokeWidth="1.5" />
              <path d="M32 5.5C25.5 2 20.5 3 17 7v17c4-4 9-5 15-2V5.5Z" stroke="currentColor" strokeWidth="1.5" />
            </svg>
          </div>
          <strong className="exam-info-cover-title">{exam.name}</strong>
          {examYear > 0 && <span className="exam-info-cover-year">{examYear}</span>}
          <div className="exam-info-cover-footer"><span>{examYear || '—'}</span><span>◫</span></div>
        </div>

        <div className="exam-info-summary">
          <div className="exam-info-title-row">
            <div className="exam-info-title-copy">
              <h1>{exam.name}</h1>
              <span className="exam-info-code">ID: {exam.code}</span>
            </div>
            <div className="exam-info-icon-actions">
              <button type="button" onClick={onEditExam} aria-label="Chỉnh sửa đề thi" title="Chỉnh sửa">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z" />
                </svg>
              </button>
              <button type="button" className="is-danger" onClick={onDelete} aria-label="Xóa đề thi" title="Xóa">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" />
                </svg>
              </button>
            </div>
          </div>

          <div className="exam-info-badges">
            <span className={exam.privacy === 'private' ? 'is-private' : 'is-public'}><i /> {exam.privacy === 'private' ? 'Riêng tư' : 'Công khai'}</span>
            {exam.passwordEnabled
              ? <span>▣&nbsp; Mã bảo mật: {exam.password}</span>
              : <span>▣&nbsp; Không đặt mã bảo mật</span>}
          </div>

          <div className="exam-info-author">
            <span className="exam-info-avatar">{ownerInitials || '?'}</span>
            <strong>{ownerName}</strong>
          </div>

          <div className="exam-info-metrics">
            <span><b>▣</b> {exam.questions} câu hỏi</span>
            <span><b>◷</b> {exam.duration} phút</span>
            <span><b>◉</b> {exam.startDate} - {exam.endDate}</span>
          </div>

          <div className="exam-info-dates">
            <span>□&nbsp; Ngày tạo: {exam.createdDate || formatDate(exam.created_at)}</span>
            <span>◴&nbsp; Cập nhật lần cuối: {formatDate(exam.updated_at)}</span>
          </div>

          <div className="exam-info-actions">
            <button type="button" className="exam-info-primary" onClick={onViewExam}>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" /><circle cx="12" cy="12" r="3" />
              </svg>
              Xem đề thi
            </button>
          </div>
        </div>
      </section>

      <section className="exam-info-candidates">
        <header className="exam-info-candidates-heading">
          <h2>Thí sinh dự thi</h2>
        </header>
        <div className="exam-info-empty" role="status">
          Chưa có API kết quả dự thi được kết nối. Danh sách thí sinh sẽ hiển thị tại đây khi backend hỗ trợ.
        </div>
      </section>
    </div>
  );
}
