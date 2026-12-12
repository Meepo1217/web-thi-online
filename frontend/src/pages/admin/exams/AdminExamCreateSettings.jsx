import './admin-exams-create-3.css';

const STEPS = [
  { number: 1, title: 'Thông tin cơ bản', icon: 'ⓘ' },
  { number: 2, title: 'Soạn câu hỏi', icon: '☷' },
  { number: 3, title: 'Cài đặt nâng cao', icon: '▦' },
];

const CHAPTERS = [
  ['Chương 1: Khảo sát & đồ thị hàm số', 14],
  ['Chương 2: Hàm số mũ & Logarit', 11],
  ['Chương 3: Nguyên hàm & Tích phân', 12],
  ['Chương 4: Số phức & Tọa độ Oxyz', 10],
];

const LEVELS = [
  ['Nhận biết', '#2563eb'],
  ['Thông hiểu', '#16a34a'],
  ['Vận dụng', '#ef4444'],
  ['Vận dụng cao', '#111827'],
];

const CHEAT_OPTIONS = [
  ['blockCopyPaste', 'Chặn sao chép & dán', 'Vô hiệu hóa thao tác sao chép nội dung câu hỏi.', 'Bảo vệ'],
  ['requireFullscreen', 'Bắt buộc toàn màn hình', 'Nhắc nhở khi thí sinh thoát chế độ làm bài.', 'Full Lock'],
  ['detectTabSwitch', 'Giới hạn chuyển tab', 'Ghi nhận hành vi rời khỏi cửa sổ bài thi.', 'Tối đa 3 lần'],
  ['cameraMonitoring', 'Giám sát camera', 'Kiểm tra hình ảnh trong suốt phiên thi.', 'EduProctor'],
  ['disableContextMenu', 'Vô hiệu hóa menu chuột phải', 'Ngăn mở menu ngữ cảnh và công cụ trình duyệt.', 'Đề thi'],
];

function SettingToggle({ checked, onChange, title, description, badge }) {
  return (
    <label className="exam-setting-toggle">
      <span className="exam-setting-toggle-icon">▣</span>
      <span className="exam-setting-toggle-copy">
        <strong>{title} {badge && <small>{badge}</small>}</strong>
        <small>{description}</small>
      </span>
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
    </label>
  );
}

function SwitchRow({ checked, onChange, title, description }) {
  return (
    <label className="exam-settings-switch">
      <span><strong>{title}</strong><small>{description}</small></span>
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} />
    </label>
  );
}

export default function AdminExamCreateSettings({
  draft,
  onChange,
  onStepChange,
  onPrevious,
  onSave,
  onCancel,
  isEditing,
  isSaving,
}) {
  const settings = draft.settings;
  const updateSetting = (field, value) => onChange({
    ...draft,
    settings: { ...settings, [field]: value },
  });
  const updateMatrixValue = (field, index, value) => {
    const nextValues = [...settings[field]];
    nextValues[index] = Number(value);
    updateSetting(field, nextValues);
  };
  const chapterTotal = settings.selectedChapters.reduce((sum, value) => sum + Number(value || 0), 0);
  const difficultyTotal = settings.difficultyMatrix.reduce((sum, value) => sum + Number(value || 0), 0);
  const updateReviewPermissions = (value) => onChange({
    ...draft,
    settings: { ...settings, allowReview: value, showExplanations: value },
  });

  return (
    <div className="admin-exam-create admin-exam-create-settings">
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
            className={`exam-create-step ${step.number === 3 ? 'is-active is-current' : ''}`}
            onClick={() => onStepChange(step.number)}
            aria-current={step.number === 3 ? 'step' : undefined}
          >
            <span className="exam-create-step-icon">{step.icon}</span>
            <span>{step.title}</span>
            {step.number === 2 && <b>{draft.questionCount}</b>}
          </button>
        ))}
      </nav>

      <main className="exam-create-settings-main">
        <section className="exam-settings-card">
          <header className="exam-settings-heading">
            <span>◷</span>
            <div><h2>1. Thời gian &amp; Giới hạn số lần làm bài</h2><p>Cấu hình thời lượng thi, khung giờ mở đề và chế độ tính điểm khi thi lại.</p></div>
            <b>Bắt buộc</b>
          </header>

          <div className="exam-settings-top-fields">
            <label className="exam-settings-field">
              <span>◴&nbsp; Thời gian làm bài thi</span>
              <div className="exam-settings-input-suffix"><input type="number" min="1" max="600" value={draft.duration} onChange={(event) => onChange({ ...draft, duration: Number(event.target.value) })} /><small>phút</small></div>
              <small>Đếm ngược kích hoạt khi bắt đầu làm bài.</small>
            </label>
            <label className="exam-settings-field">
              <span>▣&nbsp; Số câu hỏi của đề thi</span>
              <div className="exam-settings-input-suffix"><input type="number" min="1" max="200" value={draft.questionCount} onChange={(event) => onChange({ ...draft, questionCount: Number(event.target.value) })} /><small>câu</small></div>
              <small>Số lượng câu hỏi thí sinh cần hoàn thành.</small>
            </label>
            <div className="exam-settings-auto-submit">
              <SwitchRow checked={settings.autoSubmit} onChange={(value) => updateSetting('autoSubmit', value)} title="Tự động nộp bài" description="Khi hết 00:00, hệ thống tự động thu bài và niêm phong kết quả." />
            </div>
          </div>

          <div className="exam-settings-time-range">
            <label className="exam-settings-field">
              <span>▣&nbsp; Thời gian mở đề (Bắt đầu)</span>
              <div className="exam-settings-datetime"><input type="date" value={settings.startDate} onChange={(event) => updateSetting('startDate', event.target.value)} /><input type="time" value={settings.startTime} onChange={(event) => updateSetting('startTime', event.target.value)} /></div>
              <small>Thí sinh chỉ được vào phòng thi tại thời điểm này.</small>
            </label>
            <label className="exam-settings-field">
              <span>▣&nbsp; Thời gian đóng đề (Kết thúc)</span>
              <div className="exam-settings-datetime"><input type="date" value={settings.endDate} onChange={(event) => updateSetting('endDate', event.target.value)} /><input type="time" value={settings.endTime} onChange={(event) => updateSetting('endTime', event.target.value)} /></div>
              <small>Cổng làm bài tự động khóa sau mốc này.</small>
            </label>
          </div>

          <div className="exam-settings-retake">
            <SwitchRow checked={settings.allowRetake} onChange={(value) => updateSetting('allowRetake', value)} title="Cho phép thí sinh thi lại" description="Cho phép nộp bài nhiều lần để cải thiện điểm số." />
            <label className="exam-settings-field">
              <span>Số lần thi tối đa:</span>
              <div className="exam-settings-input-suffix"><input type="number" min="1" max="20" value={settings.maxAttempts} onChange={(event) => updateSetting('maxAttempts', Number(event.target.value))} /><small>lượt thi</small></div>
              <small>Nhập 1 để chỉ cho phép thi một lần duy nhất.</small>
            </label>
          </div>
        </section>

        <section className="exam-settings-card">
          <header className="exam-settings-heading">
            <span className="is-red">⬟</span>
            <div><h2>2. Mức độ Chống gian lận &amp; Giám sát AI (EduProctor™)</h2><p>Tùy chỉnh linh hoạt các cơ chế kiểm soát và giám sát thông minh theo mục đích thi.</p></div>
            <b className="exam-settings-enabled">5/6 Đang bật</b>
          </header>
          <div className="exam-settings-cheat-grid">
            {CHEAT_OPTIONS.map(([field, title, description, badge]) => (
              <SettingToggle
                key={field}
                checked={settings[field]}
                onChange={(value) => updateSetting(field, value)}
                title={title}
                description={description}
                badge={badge}
              />
            ))}
            <label className="exam-settings-violation-card">
              <span><strong>Số lần gian lận</strong><small>Số lần gian lận trước khi khóa bài thi.</small></span>
              <input type="number" min="1" max="10" value={settings.maxViolations} onChange={(event) => updateSetting('maxViolations', Number(event.target.value))} />
            </label>
          </div>
        </section>

        <section className="exam-settings-card exam-settings-matrix-card">
          <header className="exam-settings-heading">
            <span className="is-green">▧</span>
            <div><h2>3. Xáo trộn đề thi &amp; Ma trận phân loại kiến thức</h2><p>Thiết lập chọn số câu theo chương, câu hỏi ngẫu nhiên và ma trận phân bổ câu hỏi.</p></div>
            <label className="exam-settings-matrix-switch">Ma trận {draft.questionCount} câu <input type="checkbox" checked={settings.matrixEnabled} onChange={(event) => updateSetting('matrixEnabled', event.target.checked)} /></label>
          </header>

          <div className="exam-settings-matrix-section">
            <div className="exam-settings-matrix-label"><strong>▣&nbsp; 1. Chọn số câu hỏi theo từng Chương (Tổng: {chapterTotal}/45 câu sẵn có)</strong><span>Đã chọn: <b>{chapterTotal} câu</b></span></div>
            <div className="exam-settings-chapter-grid">
              {CHAPTERS.map(([chapter, available], index) => (
                <label key={chapter}>
                  <input type="checkbox" checked={Number(settings.selectedChapters[index]) > 0} onChange={(event) => updateMatrixValue('selectedChapters', index, event.target.checked ? 10 : 0)} />
                  <span><strong>{chapter}</strong><small>Ngân hàng có: {available} câu</small></span>
                  <input className="exam-settings-count-input" type="number" min="0" max={available} value={settings.selectedChapters[index]} onChange={(event) => updateMatrixValue('selectedChapters', index, event.target.value)} />
                  <small>/ {available} câu</small>
                </label>
              ))}
            </div>
          </div>

          <div className="exam-settings-matrix-section">
            <div className="exam-settings-matrix-label"><strong>◉&nbsp; 2. Cấu hình phân bổ theo Mức độ nhận thức (Độ khó)</strong><span>◉ Tổng: {difficultyTotal === Number(draft.questionCount) ? '100%' : `${difficultyTotal} câu`}</span></div>
            <div className="exam-settings-level-grid">
              {LEVELS.map(([level, color], index) => {
                const percent = difficultyTotal ? Math.round((settings.difficultyMatrix[index] / difficultyTotal) * 100) : 0;
                return (
                  <label key={level} style={{ '--level-color': color }}>
                    <span><i />{level}</span>
                    <input type="number" min="0" value={settings.difficultyMatrix[index]} onChange={(event) => updateMatrixValue('difficultyMatrix', index, event.target.value)} />
                    <small>câu</small>
                    <b>{percent}%</b>
                  </label>
                );
              })}
            </div>
          </div>

          <div className="exam-settings-shuffle">
            <SettingToggle checked={settings.randomizeQuestions} onChange={(value) => updateSetting('randomizeQuestions', value)} title="Xáo trộn thứ tự câu hỏi" description="Mỗi thí sinh nhận một thứ tự câu hỏi khác nhau." />
            <SettingToggle checked={settings.randomizeAnswers} onChange={(value) => updateSetting('randomizeAnswers', value)} title="Xáo trộn phương án trả lời" description="Đổi thứ tự đáp án trong từng câu hỏi." />
          </div>
        </section>

        <section className="exam-settings-card exam-settings-result-card">
          <header className="exam-settings-heading">
            <span className="is-purple">◉</span>
            <div><h2>4. Hiển thị kết quả &amp; Xem lại bài thi</h2><p>Kiểm soát thời điểm công bố điểm số và quyền xem lời giải chi tiết.</p></div>
          </header>
          <div className="exam-settings-result-grid">
            <fieldset className="exam-settings-radio-group">
              <legend>Khi nào thí sinh được xem điểm số?</legend>
              {[
                ['immediate', 'Hiển thị ngay sau khi nộp bài'],
                ['after-close', 'Chỉ xem sau khi toàn bộ phòng thi đóng (11:30)'],
                ['manual', 'Không công bố điểm (Giảng viên thông báo riêng)'],
              ].map(([value, title]) => (
                <label className={settings.scoreVisibility === value ? 'is-selected' : ''} key={value}>
                  <input type="radio" name="score-visibility" value={value} checked={settings.scoreVisibility === value} onChange={() => updateSetting('scoreVisibility', value)} />
                  <span>{title}</span>
                </label>
              ))}
            </fieldset>
            <div className="exam-settings-review-permissions">
              <strong>Quyền xem lại bài &amp; Đáp án:</strong>
              <SettingToggle checked={settings.showCorrectAnswers} onChange={(value) => updateSetting('showCorrectAnswers', value)} title="Cho phép xem lại danh sách câu đúng / sai" description="" />
              <SettingToggle checked={settings.showExplanations && settings.allowReview} onChange={updateReviewPermissions} title="Cho phép xem lời giải và phương pháp chi tiết" description="" />
            </div>
          </div>
        </section>
      </main>

      <footer className="exam-create-sticky-footer">
        <button type="button" className="exam-create-footer-cancel" onClick={onCancel}>Thoát</button>
        <div><button type="button" className="exam-create-footer-secondary" onClick={onPrevious}>← Quay lại câu hỏi</button><button type="button" className="exam-create-footer-primary" onClick={onSave} disabled={isSaving}>{isSaving ? 'Đang lưu...' : draft.name.trim() ? (isEditing ? 'Lưu thay đổi' : 'Tạo đề thi') : 'Tiếp theo'}</button></div>
      </footer>
    </div>
  );
}
