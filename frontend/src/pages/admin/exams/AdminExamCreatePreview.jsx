import { useState } from 'react';
import './admin-exams-create-2.css';

const EMPTY_QUESTION = {
  stem: '',
  options: ['', '', '', ''],
  answerIndex: 0,
  explanation: '',
  difficulty: 'Nhận biết',
  score: 0.25,
};

const createQuestion = () => ({ ...EMPTY_QUESTION, options: [...EMPTY_QUESTION.options] });

const STEPS = [
  { number: 1, title: 'Thông tin cơ bản' },
  { number: 2, title: 'Soạn câu hỏi' },
  { number: 3, title: 'Cài đặt nâng cao' },
];

export default function AdminExamCreatePreview({ draft, onChange, onStepChange, onPrevious, onNext, onCancel, isEditing }) {
  const [activeQuestion, setActiveQuestion] = useState(0);
  const [filter, setFilter] = useState('all');
  const questionItems = draft.questionItems || [];
  const question = questionItems[activeQuestion] || createQuestion();
  const visibleQuestionCount = Math.min(Math.max(Number(draft.questionCount) || 1, 1), 100);

  const updateQuestion = (updates) => {
    const updatedItems = [...questionItems];
    while (updatedItems.length <= activeQuestion) {
      updatedItems.push(createQuestion());
    }
    updatedItems[activeQuestion] = { ...updatedItems[activeQuestion], ...updates };
    onChange({ ...draft, questionItems: updatedItems });
  };

  const updateOption = (index, value) => {
    const options = question.options.map((option, optionIndex) => (
      index === optionIndex ? value : option
    ));
    updateQuestion({ options });
  };

  const addQuestion = () => {
    const nextIndex = questionItems.length;
    onChange((previous) => ({
      ...previous,
      questionCount: Math.max(Number(previous.questionCount) || 0, nextIndex + 1),
      questionItems: [...(previous.questionItems || []), createQuestion()],
    }));
    setActiveQuestion(nextIndex);
  };

  const duplicateQuestion = () => {
    const nextIndex = questionItems.length;
    onChange({
      ...draft,
      questionCount: Math.max(Number(draft.questionCount) || 0, nextIndex + 1),
      questionItems: [...questionItems, { ...question, options: [...question.options] }],
    });
    setActiveQuestion(nextIndex);
  };

  const deleteQuestion = () => {
    if (questionItems.length <= 1) {
      onChange({ ...draft, questionItems: [createQuestion()] });
      setActiveQuestion(0);
      return;
    }

    const nextItems = questionItems.filter((_, index) => index !== activeQuestion);
    onChange({
      ...draft,
      questionCount: Math.max(1, Number(draft.questionCount) - 1),
      questionItems: nextItems,
    });
    setActiveQuestion((index) => Math.min(index, nextItems.length - 1));
  };

  return (
    <div className="admin-exam-create admin-exam-create-preview">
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
            className={`exam-create-step ${step.number === 2 ? 'is-active is-current' : ''}`}
            onClick={() => onStepChange(step.number)}
            aria-current={step.number === 2 ? 'step' : undefined}
          >
            <span className="exam-create-step-icon">{step.number === 1 ? 'ⓘ' : step.number === 2 ? '☷' : '▦'}</span>
            <span>{step.title}</span>
            {step.number === 2 && <b>{visibleQuestionCount}</b>}
          </button>
        ))}
      </nav>

      <div className="exam-create-preview-layout">
        <main className="exam-create-question-editor">
          <article className="exam-create-question-card">
            <header className="exam-create-question-header">
              <div><span className="exam-create-question-index">CÂU {String(activeQuestion + 1).padStart(2, '0')}</span><h2>Chương {activeQuestion + 1} · Soạn câu hỏi</h2></div>
              <div className="exam-create-question-controls">
                <label>
                  <span>Độ khó</span>
                  <select value={question.difficulty || 'Nhận biết'} onChange={(event) => updateQuestion({ difficulty: event.target.value })}>
                    <option>Nhận biết</option>
                    <option>Thông hiểu</option>
                    <option>Vận dụng</option>
                    <option>Vận dụng cao</option>
                  </select>
                </label>
                <label>
                  <span>Điểm</span>
                  <input type="number" min="0" step="0.05" value={question.score ?? 0.25} onChange={(event) => updateQuestion({ score: Number(event.target.value) })} />
                </label>
                <button type="button" className="exam-create-icon-button" onClick={duplicateQuestion} title="Nhân đôi câu hỏi" aria-label="Nhân đôi câu hỏi">✎</button>
                <button type="button" className="exam-create-icon-button is-danger" onClick={deleteQuestion} title="Xóa câu hỏi" aria-label="Xóa câu hỏi">×</button>
              </div>
            </header>

            <div className="exam-create-editor-toolbar" role="toolbar" aria-label="Định dạng câu hỏi">
              <button type="button" title="In đậm"><strong>B</strong></button>
              <button type="button" title="In nghiêng"><em>I</em></button>
              <button type="button" title="Gạch chân"><u>U</u></button>
              <span />
              <button type="button" className="exam-create-formula-button" title="Chèn công thức toán">∑ <small>Chèn công thức / LaTeX</small></button>
              <button type="button" title="Đính kèm hình ảnh">▧</button>
            </div>

            <label className="exam-create-question-stem">
              <span>Nội dung đề bài câu hỏi:</span>
              <textarea
                rows={5}
                maxLength={10000}
                value={question.stem || ''}
                onChange={(event) => updateQuestion({ stem: event.target.value })}
                placeholder="Nhập nội dung câu hỏi..."
              />
            </label>

            <div className="exam-create-question-illustration">
              <span>HÌNH MINH HỌA / BẢNG BIẾN THIÊN</span>
              <div className="exam-create-variation-table">
                <span>x</span><strong>−∞</strong><i>0</i><strong>+∞</strong>
                <span>f′(x)</span><b>+</b><b>0</b><b>−</b>
                <span>f(x)</span><b>↗</b><b>max</b><b>↘</b>
              </div>
            </div>

            <fieldset className="exam-create-answer-options">
              <legend>Phương án trả lời <small>Chọn đáp án đúng</small></legend>
              {question.options.map((option, index) => (
                <label className={`exam-create-answer-option ${question.answerIndex === index ? 'is-correct' : ''}`} key={`answer-${index}`}>
                  <input
                    type="radio"
                    name={`question-${activeQuestion}-correct`}
                    checked={question.answerIndex === index}
                    onChange={() => updateQuestion({ answerIndex: index })}
                  />
                  <span className="exam-create-answer-letter">{String.fromCharCode(65 + index)}</span>
                  <input
                    type="text"
                    value={option}
                    onChange={(event) => updateOption(index, event.target.value)}
                    placeholder={`Nhập phương án ${String.fromCharCode(65 + index)}...`}
                  />
                  {question.answerIndex === index && <span className="exam-create-correct-chip">ĐÁP ÁN ĐÚNG</span>}
                </label>
              ))}
            </fieldset>

            <label className="exam-create-question-explanation">
              <span>Lời giải vắn tắt / hướng dẫn giải</span>
              <textarea rows={3} value={question.explanation || ''} onChange={(event) => updateQuestion({ explanation: event.target.value })} placeholder="Nhập phương pháp giải, lời giải chi tiết hoặc phân tích lỗi sai..." />
            </label>

            <div className="exam-create-question-actions">
              <button type="button" onClick={duplicateQuestion}>⧉ Nhân đôi câu hỏi</button>
              <button type="button" onClick={onNext}>Lưu câu hỏi &amp; tiếp tục →</button>
            </div>
          </article>

          <div className="exam-create-question-pagination">
            <button type="button" disabled={activeQuestion === 0} onClick={() => setActiveQuestion((index) => Math.max(index - 1, 0))}>← Trước</button>
            <span>Câu {activeQuestion + 1} / {visibleQuestionCount}</span>
            <button type="button" disabled={activeQuestion + 1 >= visibleQuestionCount} onClick={() => setActiveQuestion((index) => Math.min(index + 1, visibleQuestionCount - 1))}>Sau →</button>
          </div>
        </main>

        <aside className="exam-create-question-palette">
          <div className="exam-create-palette-heading">
            <div><h2>Danh sách câu hỏi</h2><span>{questionItems.length} / {visibleQuestionCount} câu đã soạn</span></div>
            <span className="exam-create-palette-count">{visibleQuestionCount}</span>
          </div>
          <div className="exam-create-palette-filters" role="group" aria-label="Lọc câu hỏi">
            {[
              ['all', 'Tất cả'],
              ['written', 'Đã soạn'],
              ['empty', 'Chưa soạn'],
            ].map(([value, label]) => (
              <button key={value} type="button" className={filter === value ? 'is-active' : ''} onClick={() => setFilter(value)}>{label}</button>
            ))}
          </div>
          <div className="exam-create-palette-grid">
            {Array.from({ length: visibleQuestionCount }, (_, index) => {
              const isWritten = Boolean(questionItems[index]?.stem?.trim());
              if ((filter === 'written' && !isWritten) || (filter === 'empty' && isWritten)) {
                return null;
              }

              const difficultyLabels = ['TH', 'NB', 'TH', 'VD', 'VDC'];
              const isSelected = activeQuestion === index;

              return (
                <button
                  type="button"
                  key={index}
                  className={`${isSelected ? 'is-current' : ''} ${isWritten ? 'is-written' : ''}`}
                  onClick={() => setActiveQuestion(index)}
                  aria-label={`Chọn câu ${index + 1}${isWritten ? ', đã soạn' : ', chưa soạn'}`}
                >
                  <span>{String(index + 1).padStart(2, '0')}</span>
                  <small>{difficultyLabels[index % difficultyLabels.length]}</small>
                  {isWritten && <i>✓</i>}
                </button>
              );
            })}
          </div>
          <button type="button" className="exam-create-bank-button" onClick={addQuestion}>⊕ Chọn từ ngân hàng câu hỏi</button>
          <div className="exam-create-palette-legend"><span><i className="is-current" />Đang chỉnh sửa</span><span><i className="is-written" />Đã soạn</span></div>
        </aside>
      </div>

      <footer className="exam-create-sticky-footer">
        <button type="button" className="exam-create-footer-cancel" onClick={onCancel}>Thoát</button>
        <div><button type="button" className="exam-create-footer-secondary" onClick={onPrevious}>← Thông tin cơ bản</button><button type="button" className="exam-create-footer-primary" onClick={onNext}>Tiếp theo</button></div>
      </footer>
    </div>
  );
}
