import React from 'react';
import {
  IconEdit,
  IconTrash,
  IconCheck,
} from '../../../../components/ui/icons';

/**
 * ExamQuestionItem
 * Thẻ hiển thị từng câu hỏi chi tiết trong đề thi (có đồ thị vector minh họa & đáp án đúng nổi bật)
 */
export default function ExamQuestionItem({
  question,
  isFocused = false,
  onEditQuestion,
  onRemoveQuestion,
}) {
  return (
    <article
      id={`exam-question-${question.id}`}
      className={`ed-question-card ${isFocused ? 'is-focused' : ''}`}
    >
      {/* Card Header */}
      <div className="ed-q-header">
        <div className="ed-q-meta-left">
          <span className="ed-q-number-badge">{question.numberLabel}</span>
          <span className="ed-q-bloom-badge">{question.bloomLabel}</span>
          <span className="ed-q-meta-text">{question.points}</span>
          <span className="ed-q-meta-sep" aria-hidden="true">•</span>
          <span className="ed-q-meta-text">{question.chapterName}</span>
        </div>

        <div className="ed-q-actions">
          <button
            type="button"
            className="ed-q-icon-btn"
            title={`Chỉnh sửa ${question.numberLabel}`}
            aria-label={`Chỉnh sửa ${question.numberLabel}`}
            onClick={() => onEditQuestion?.(question)}
          >
            <IconEdit width={13} height={14} color="currentColor" />
          </button>

          <button
            type="button"
            className="ed-q-icon-btn ed-q-icon-btn--danger"
            title={`Gỡ ${question.numberLabel} khỏi đề`}
            aria-label={`Gỡ ${question.numberLabel} khỏi đề`}
            onClick={() => onRemoveQuestion?.(question)}
          >
            <IconTrash width={12} height={13.5} color="currentColor" />
          </button>
        </div>
      </div>

      {/* Question Stem */}
      <div className="ed-q-body">
        <p className="ed-q-stem">
          {question.stemParts.map((part, idx) =>
            part.isMath ? (
              <span key={idx} className="ed-math-expr">
                {part.text}
              </span>
            ) : (
              <React.Fragment key={idx}>{part.text}</React.Fragment>
            )
          )}
        </p>

        {/* Ảnh minh họa thật (nếu câu hỏi có đính kèm ảnh) */}
        {question.imageUrl && (
          <div className="ed-graph-box" style={{ padding: '12px', textAlign: 'center' }}>
            <img
              src={question.imageUrl}
              alt="Ảnh minh họa câu hỏi"
              style={{
                maxWidth: '100%',
                maxHeight: '300px',
                objectFit: 'contain',
                borderRadius: '8px',
              }}
            />
          </div>
        )}

        {/* Option Stack (2x2 Grid) */}
        <div className="ed-options-grid">
          {question.options.map((opt) => (
            <div
              key={opt.key}
              className={`ed-option-card ${opt.isCorrect ? 'is-correct' : ''}`}
            >
              <div className="ed-option-left">
                <span className="ed-option-letter">{opt.key}</span>
                <span className="ed-option-text">{opt.text}</span>
              </div>

              {opt.isCorrect && (
                <div className="ed-correct-pill">
                  <IconCheck width={12} height={12} color="#069669" />
                  <span>ĐÁP ÁN ĐÚNG</span>
                </div>
              )}
            </div>
          ))}
        </div>
      </div>
    </article>
  );
}
