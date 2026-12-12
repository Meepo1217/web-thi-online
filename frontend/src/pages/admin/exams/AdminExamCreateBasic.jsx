import './admin-exams-create-1.css';

const STEPS = [
  { number: 1, title: 'Thông tin cơ bản', icon: 'ⓘ' },
  { number: 2, title: 'Soạn câu hỏi', icon: '☷' },
  { number: 3, title: 'Cài đặt nâng cao', icon: '▦' },
];

function ToggleRow({ title, description, checked, onChange }) {
  return (
    <label className="exam-create-security-toggle">
      <span><strong>{title}</strong><small>{description}</small></span>
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
    </label>
  );
}

export default function AdminExamCreateBasic({
  draft,
  subjects,
  subjectsError,
  isSubjectsLoading,
  onChange,
  onStepChange,
  onNext,
  onCancel,
  isEditing,
}) {
  const update = (field, value) => onChange({ ...draft, [field]: value });
  const updateSetting = (field, value) => onChange({
    ...draft,
    settings: { ...draft.settings, [field]: value },
  });

  const handleSubmit = (event) => {
    event.preventDefault();
    onNext();
  };

  return (
    <div className="admin-exam-create admin-exam-create-basic">
      <header className="exam-create-header">
        <button type="button" className="exam-create-back-button" onClick={onCancel} aria-label="Quay lại">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="m15 18-6-6 6-6" /></svg>
        </button>
        <h1>{isEditing ? 'Chỉnh sửa đề thi' : 'Tạo đề thi mới'}</h1>
      </header>

      <nav className="exam-create-steps" aria-label="Các bước tạo đề thi">
        {STEPS.map((step) => (
          <button
            key={step.number}
            type="button"
            className={`exam-create-step ${step.number === 1 ? 'is-active is-current' : ''}`}
            onClick={() => onStepChange(step.number)}
            aria-current={step.number === 1 ? 'step' : undefined}
          >
            <span className="exam-create-step-icon">{step.icon}</span>
            <span>{step.title}</span>
            {step.number === 2 && <b>{draft.questionCount}</b>}
          </button>
        ))}
      </nav>

      <form className="exam-create-basic-layout" onSubmit={handleSubmit}>
        <section className="exam-create-basic-card">
          <header className="exam-create-card-heading">
            <div><h2>Thông tin cơ bản</h2></div>
            <span>* Thông tin bắt buộc</span>
          </header>

          <label className="exam-create-field exam-create-field-full">
            <span>Tên đề thi <b>*</b></span>
            <input
              type="text"
              maxLength={180}
              required
              value={draft.name}
              placeholder="Ví dụ: Đề thi thử THPT Quốc Gia 2026 - Môn Toán (Lần 1)"
              onChange={(event) => update('name', event.target.value)}
            />
          </label>

          <div className="exam-create-field-row">
            <label className="exam-create-field">
              <span>Trình độ / Môn học <b>*</b></span>
              <select required value={draft.subject} onChange={(event) => update('subject', event.target.value)}>
                <option value="" disabled>
                  {isSubjectsLoading ? 'Đang tải môn học...' : 'Chọn môn học'}
                </option>
                {draft.subject && !subjects.some((subject) => subject.name === draft.subject) && (
                  <option value={draft.subject}>{draft.subject}</option>
                )}
                {subjects.map((subject) => (
                  <option key={subject.id} value={subject.name}>{subject.name}</option>
                ))}
              </select>
              {subjectsError && <small role="alert">{subjectsError}</small>}
            </label>
            <label className="exam-create-field">
              <span>Thời gian làm bài (Phút)</span>
              <div className="exam-create-duration-input">
                <input type="number" min="1" max="600" value={draft.duration} onChange={(event) => update('duration', Number(event.target.value))} />
                <span>phút</span>
              </div>
            </label>
          </div>

          <label className="exam-create-field exam-create-field-full">
            <span>Mô tả đề thi</span>
            <textarea
              rows={5}
              maxLength={2000}
              value={draft.description}
              onChange={(event) => update('description', event.target.value)}
              placeholder="Nhập mô tả và lưu ý dành cho thí sinh..."
            />
          </label>
        </section>

        <aside className="exam-create-access-card">
          <header className="exam-create-access-heading">
            <h2>Cấu hình truy cập &amp; Bảo mật</h2>
            <span aria-hidden="true">◈</span>
          </header>

          <div className="exam-create-access-note">
            <span>ⓘ</span>
            <p>Cấu hình này chỉ áp dụng khi truy cập ôn thi &amp; kỳ kiểm tra trực tuyến có giám sát.</p>
          </div>

          <label className="exam-create-field">
            <span>Phạm vi chia sẻ <b>*</b></span>
            <select value={draft.privacy} onChange={(event) => update('privacy', event.target.value)}>
              <option value="private">♙&nbsp; Riêng tư</option>
              <option value="public">◎&nbsp; Công khai</option>
            </select>
            <small>{draft.privacy === 'private' ? 'Chỉ mình bạn và thành viên được mời mới có thể truy cập làm bài.' : 'Thí sinh được phân quyền có thể truy cập và làm bài.'}</small>
          </label>

          <div className="exam-create-password-box">
            <label className="exam-create-password-toggle">
              <input type="checkbox" checked={draft.passwordEnabled} onChange={(event) => update('passwordEnabled', event.target.checked)} />
              <strong>Bảo vệ bằng mật khẩu phòng thi</strong>
            </label>
            {draft.passwordEnabled && (
              <label className="exam-create-password-input">
                <span aria-hidden="true">⚿</span>
                <input type="text" aria-label="Mật khẩu phòng thi" value={draft.password} onChange={(event) => update('password', event.target.value)} />
              </label>
            )}
          </div>

          <div className="exam-create-security-options">
            <ToggleRow
              title="Xáo trộn câu hỏi & đáp án"
              description="Tạo mã đề ngẫu nhiên cho từng thí sinh"
              checked={draft.settings.randomizeQuestions}
              onChange={(value) => updateSetting('randomizeQuestions', value)}
            />
            <ToggleRow
              title="Giám sát chống gian lận"
              description="Toàn màn hình & cảnh báo rời tab"
              checked={draft.settings.detectTabSwitch}
              onChange={(value) => updateSetting('detectTabSwitch', value)}
            />
          </div>
        </aside>

        <footer className="exam-create-sticky-footer">
          <button type="button" className="exam-create-footer-cancel" onClick={onCancel}>Hủy</button>
          <button type="submit" className="exam-create-footer-primary">Tiếp theo</button>
        </footer>
      </form>
    </div>
  );
}
