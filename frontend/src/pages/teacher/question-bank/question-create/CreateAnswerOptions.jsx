import React from 'react';
import { IconCheck } from '../../../../components/ui/icons';

const OPTION_LETTERS = ['A', 'B', 'C', 'D'];

/**
 * CreateAnswerOptions - Card 2: 4 phương án trả lời trắc nghiệm (A, B, C, D)
 * Dùng chung cho Tạo mới, Chỉnh sửa và Chi tiết (readOnly).
 */
export default function CreateAnswerOptions({
  options,
  onSelectCorrect,
  onChangeOptionText,
  readOnly = false,
}) {
  return (
    <div className="qc-card qc-options-card">
      {/* 1. Header */}
      <div className="qc-card-header qc-card-header--with-subtitle">
        <div className="qc-card-label">
          <span className="qc-step-badge qc-step-badge--primary">2</span>
          <h2 className="qc-card-title">Các phương án trả lời</h2>
          {!readOnly && (
            <span className="qc-required-star" aria-label="Bắt buộc">*</span>
          )}
        </div>
        <p className="qc-card-subtitle">
          {readOnly
            ? 'Phương án được đánh dấu màu xanh là đáp án đúng'
            : 'Chọn đúng 1 đáp án đúng trong 4 phương án A, B, C, D'}
        </p>
      </div>

      {/* 2. Options Stack (4 phương án cố định A, B, C, D) */}
      <div className="qc-options-stack">
        {options.slice(0, 4).map((opt, index) => {
          const letter = OPTION_LETTERS[index] || opt.letter || String.fromCharCode(65 + index);
          const isSelected = Boolean(opt.isCorrect);

          return (
            <div
              key={opt.id || index}
              className={`qc-option-row ${isSelected ? 'qc-option-row--selected' : ''}`}
            >
              {/* Custom Radio Selector */}
              <button
                type="button"
                className={`qc-option-radio ${isSelected ? 'qc-option-radio--checked' : ''}`}
                onClick={() => !readOnly && onSelectCorrect && onSelectCorrect(opt.id)}
                disabled={readOnly}
                title={readOnly ? (isSelected ? 'Đáp án đúng' : '') : `Đánh dấu đáp án ${letter} là đáp án đúng`}
                aria-checked={isSelected}
                role="radio"
                style={readOnly ? { cursor: 'default' } : undefined}
              >
                {isSelected && (
                  <span className="qc-radio-check-icon">
                    <IconCheck width={12} height={10} color="#FFFFFF" />
                  </span>
                )}
              </button>

              {/* Option Letter Badge (A, B, C, D) */}
              <div className={`qc-option-badge ${isSelected ? 'qc-option-badge--active' : ''}`}>
                <span className="qc-option-badge-text">{letter}</span>
              </div>

              {/* Input / Readonly text */}
              <div className="qc-option-input-block">
                {readOnly ? (
                  <div
                    className="qc-option-input"
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      gap: '10px',
                      minHeight: '38px',
                      cursor: 'default',
                      color: '#0B1C30',
                      fontWeight: isSelected ? 600 : 400,
                    }}
                  >
                    <span>{opt.text || '(Trống)'}</span>
                    {isSelected && (
                      <span
                        style={{
                          fontSize: '11px',
                          fontWeight: 700,
                          color: '#0051D5',
                          background: '#E5EEFF',
                          padding: '3px 8px',
                          borderRadius: '999px',
                          flexShrink: 0,
                        }}
                      >
                        ĐÁP ÁN ĐÚNG
                      </span>
                    )}
                  </div>
                ) : (
                  <input
                    type="text"
                    className="qc-option-input"
                    value={opt.text}
                    onChange={(e) => onChangeOptionText && onChangeOptionText(opt.id, e.target.value)}
                    placeholder={`Nhập nội dung phương án ${letter}...`}
                  />
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
