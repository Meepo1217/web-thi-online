import { useState } from 'react';
import './admin-exams-detail.css';

const DIFFICULTY_LEVELS = ['Nhận biết', 'Thông hiểu', 'Vận dụng', 'Vận dụng cao'];
const SECURITY_OPTIONS = [
  ['blockCopyPaste', 'Chặn sao chép & dán'],
  ['requireFullscreen', 'Bắt buộc toàn màn hình'],
  ['detectTabSwitch', 'Giới hạn chuyển tab'],
  ['cameraMonitoring', 'Giám sát camera'],
  ['disableContextMenu', 'Vô hiệu hóa menu chuột phải'],
];

export default function AdminExamDetail({ exam, onBack, onEditExam, onDelete }) {
  const [selectedDifficulty, setSelectedDifficulty] = useState('all');
  const questions = Array.isArray(exam.questionItems) ? exam.questionItems : [];
  const questionCount = Number(exam.questions) || questions.length;
  const settings = exam.settings || {};
  const difficultyCounts = DIFFICULTY_LEVELS.map((difficulty) => [
    difficulty,
    questions.filter((question) => question.difficulty === difficulty).length,
  ]);
  const filteredQuestions = selectedDifficulty === 'all'
    ? questions
    : questions.filter((question) => question.difficulty === selectedDifficulty);

  return (
    <div className="admin-exam-detail">
      <header className="exam-detail-heading">
        <div className="exam-detail-title-row">
          <div>
            <h1>{exam.name}</h1>
            <span className="exam-detail-code">{exam.code}</span>
          </div>
          <div className="exam-detail-actions">
            <button type="button" onClick={onBack} aria-label="Quay lại thông tin đề thi" title="Quay lại">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="m15 18-6-6 6-6" /></svg>
            </button>
            <button type="button" onClick={onEditExam} aria-label="Chỉnh sửa đề thi" title="Chỉnh sửa">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5Z" /></svg>
            </button>
            <button type="button" className="is-danger" onClick={onDelete} aria-label="Xóa đề thi" title="Xóa">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" /></svg>
            </button>
          </div>
        </div>
        <nav className="exam-detail-filters" aria-label="Lọc câu hỏi">
          <button
            type="button"
            className={selectedDifficulty === 'all' ? 'is-active' : ''}
            onClick={() => setSelectedDifficulty('all')}
          >
            Tất cả ({questions.length})
          </button>
          {difficultyCounts.map(([difficulty, count]) => (
            <button
              type="button"
              className={selectedDifficulty === difficulty ? 'is-active' : ''}
              key={difficulty}
              onClick={() => setSelectedDifficulty(difficulty)}
            >
              {difficulty} ({count})
            </button>
          ))}
        </nav>
      </header>

      <div className="exam-detail-workspace">
        <main className="exam-detail-question-list">
          {filteredQuestions.length > 0 ? filteredQuestions.map((question, index) => {
            const options = Array.isArray(question.options) ? question.options : [];
            const correctIndex = Number.isInteger(question.answerIndex)
              ? question.answerIndex
              : options.findIndex((option) => option === question.answer);
            const number = question.number || questions.indexOf(question) + 1;

            return (
              <article className="exam-detail-question" key={`${question.stem}-${index}`}>
                <header className="exam-detail-question-meta">
                  <strong>Câu {number}</strong>
                  <span>{question.difficulty || 'Chưa phân loại'}</span>
                  {question.chapter && <small>{question.chapter}</small>}
                  <b>{question.score ?? 0} điểm</b>
                  <button type="button" aria-label={`Sửa câu ${number}`} title="Sửa câu hỏi">✎</button>
                  <button type="button" className="is-danger" aria-label={`Xóa câu ${number}`} title="Xóa câu hỏi">▤</button>
                </header>
                <p className="exam-detail-question-stem">{question.stem || 'Chưa nhập nội dung câu hỏi.'}</p>
                {options.length > 0 && (
                  <div className="exam-detail-options">
                    {options.map((option, optionIndex) => (
                      <div className={`exam-detail-option ${optionIndex === correctIndex ? 'is-correct' : ''}`} key={`${option}-${optionIndex}`}>
                        <span className="exam-detail-option-letter">{String.fromCharCode(65 + optionIndex)}</span>
                        <span>{option}</span>
                        {optionIndex === correctIndex && <span className="exam-detail-correct-label">✓</span>}
                      </div>
                    ))}
                  </div>
                )}
                {question.explanation && (
                  <div className="exam-detail-solution"><strong>◉&nbsp; Lời giải:</strong> {question.explanation}</div>
                )}
              </article>
            );
          }) : (
            <div className="exam-detail-empty" role="status">
              {questions.length === 0
                ? 'Đề thi chưa có câu hỏi được lưu.'
                : 'Không có câu hỏi thuộc mức độ này.'}
            </div>
          )}
        </main>

        <aside className="exam-detail-sidebar">
          <section className="exam-detail-palette">
            <header><h2>▦&nbsp; Mục lục câu hỏi</h2><strong>{questionCount} CÂU</strong></header>
            <div className="exam-detail-palette-legend">
              <span><i className="is-current" /> Đang xem</span>
              <span><i className="is-done" /> Đã hoàn thành</span>
              <span><i /> Chưa làm</span>
            </div>
            <div className="exam-detail-palette-grid">
              {Array.from({ length: questionCount }, (_, index) => {
                const isCurrent = index === 0 && questions.length > 0;
                const isDone = index < questions.length;

                return (
                  <button
                    type="button"
                    key={index}
                    className={`${isCurrent ? 'is-current' : ''} ${isDone && !isCurrent ? 'is-done' : ''}`}
                    aria-label={`Câu ${index + 1}${isCurrent ? ', đang xem' : isDone ? ', đã hoàn thành' : ', chưa làm'}`}
                  >
                    {String(index + 1).padStart(2, '0')}
                  </button>
                );
              })}
            </div>
          </section>

          <section className="exam-detail-policy">
            <h2>⚙&nbsp; Cấu hình &amp; Quy chế phòng thi</h2>
            <ul>
              <li><span>{settings.autoSubmit ? '✓' : '–'}</span>Tự động nộp bài khi hết giờ</li>
              <li><span>{settings.randomizeQuestions && settings.randomizeAnswers ? '✓' : '–'}</span>Đảo trật tự câu hỏi và đáp án</li>
              <li><span>{settings.showCorrectAnswers ? '✓' : '–'}</span>Hiển thị đáp án đúng</li>
              <li><span>{settings.allowReview ? '✓' : '–'}</span>Cho phép xem lại bài thi</li>
            </ul>
          </section>

          <section className="exam-detail-security">
            <h2>⬟&nbsp; Chống gian lận</h2>
            <ul>
              {SECURITY_OPTIONS.map(([key, label]) => (
                <li key={key}><span>{settings[key] ? '✓' : '–'}</span>{label}</li>
              ))}
            </ul>
          </section>
        </aside>
      </div>
    </div>
  );
}
