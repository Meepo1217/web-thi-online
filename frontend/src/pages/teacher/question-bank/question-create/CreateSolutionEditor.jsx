import React from 'react';

/**
 * CreateSolutionEditor - Card 3: Lời giải chi tiết & Phương pháp giải (Không bắt buộc)
 * Dùng chung cho Tạo mới, Chỉnh sửa và Chi tiết (readOnly).
 */
export default function CreateSolutionEditor({
  solution,
  onChangeSolution,
  readOnly = false,
}) {
  return (
    <div className="qc-card qc-solution-card">
      {/* 1. Header */}
      <div className="qc-card-header">
        <div className="qc-card-label">
          <span className="qc-step-badge qc-step-badge--soft">3</span>
          <h2 className="qc-card-title">Lời giải chi tiết & Phương pháp giải</h2>
        </div>
        <span className="qc-optional-badge">Không bắt buộc</span>
      </div>

      {/* 2. Solution Area */}
      <div className="qc-solution-editor-box">
        <div className="qc-solution-textarea-wrapper">
          {readOnly ? (
            <div
              className="qc-solution-textarea"
              style={{
                minHeight: '80px',
                whiteSpace: 'pre-wrap',
                color: solution ? '#0B1C30' : '#94A3B8',
                cursor: 'default',
              }}
            >
              {solution || 'Chưa có lời giải chi tiết cho câu hỏi này.'}
            </div>
          ) : (
            <textarea
              className="qc-solution-textarea"
              value={solution}
              onChange={(e) => onChangeSolution && onChangeSolution(e.target.value)}
              placeholder="Nhập hướng dẫn giải hoặc lời giải chi tiết (nếu có)..."
              rows={5}
            />
          )}
        </div>
      </div>
    </div>
  );
}
