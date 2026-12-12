import React from 'react';
import { IconFolder } from '../../../../components/ui/icons';

/**
 * QuestionStemCard
 * Thẻ hiển thị đề bài câu hỏi và ảnh minh họa thật (nếu câu hỏi có đính kèm ảnh)
 */
export default function QuestionStemCard({ question }) {
  return (
    <div className="qd-stem-card">
      {/* 6px Left Accent Bar */}
      <span className="qd-stem-left-accent" aria-hidden="true" />

      {/* Top Tag Row */}
      <div className="qd-stem-tags-row">
        <div className="qd-stem-subject-badge">
          <IconFolder width={14.67} height={10.67} color="#0051D5" />
          <span>{question.subjectGroup || question.subjectName || 'Ngân hàng câu hỏi'}</span>
        </div>

        {question.bloom && (
          <div className="qd-stem-bloom-badge">
            <span>MỨC ĐỘ: {question.bloom}</span>
          </div>
        )}
      </div>

      {/* Question Heading & Text */}
      <div className="qd-stem-content-block">
        <h2 className="qd-stem-heading">Nội dung câu hỏi:</h2>
        <p className="qd-stem-text" style={{ whiteSpace: 'pre-wrap' }}>
          {question.stemText || question.content}
        </p>
      </div>

      {/* Ảnh minh họa thật từ máy chủ (chỉ hiển thị khi câu hỏi có ảnh) */}
      {question.imageUrl && (
        <div className="qd-graph-canvas-wrapper">
          <div className="qd-graph-card">
            <div className="qd-svg-container" style={{ padding: '16px', textAlign: 'center' }}>
              <img
                src={question.imageUrl}
                alt="Ảnh minh họa câu hỏi"
                style={{
                  maxWidth: '100%',
                  maxHeight: '360px',
                  objectFit: 'contain',
                  borderRadius: '8px',
                }}
              />
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
