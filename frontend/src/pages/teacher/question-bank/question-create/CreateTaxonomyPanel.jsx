import React from 'react';
import { IconFolder } from '../../../../components/ui/icons';
import { DIFFICULTY_LEVELS } from './questionCreateData';

/**
 * CreateTaxonomyPanel - Cột phải: Phân loại học thuật (Môn học, Chương, Mức độ)
 * Dùng chung cho Tạo mới, Chỉnh sửa và Chi tiết (readOnly).
 */
export default function CreateTaxonomyPanel({
  taxonomy,
  subjects = [],
  chapters = [],
  loadingSubjects = false,
  loadingChapters = false,
  onSelectSubject,
  onSelectChapter,
  onSelectDifficulty,
  readOnly = false,
  readOnlyLabels = null,
}) {
  return (
    <div className="qc-card qc-taxonomy-card">
      {/* 1. Card Header */}
      <div className="qc-card-header">
        <div className="qc-card-label">
          <span className="qc-taxonomy-icon">
            <IconFolder width={17} height={15} color="#0051D5" />
          </span>
          <h2 className="qc-card-title">Phân loại học thuật</h2>
        </div>
        {!readOnly && <span className="qc-required-badge">Bắt buộc</span>}
      </div>

      {/* 2. Form Fields */}
      <div className="qc-taxonomy-fields">
        {/* Field 1: Môn học */}
        <div className="qc-form-field">
          <label className="qc-field-label" htmlFor="qc-subject-select">
            Môn học
          </label>
          <div className="qc-select-box">
            {readOnly ? (
              <div
                className="qc-select"
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  background: '#F8FAFF',
                  color: '#0B1C30',
                  cursor: 'default',
                }}
              >
                {readOnlyLabels?.subject || 'Chưa phân môn'}
              </div>
            ) : (
              <>
                <select
                  id="qc-subject-select"
                  className="qc-select"
                  value={taxonomy.subjectId}
                  disabled={loadingSubjects}
                  onChange={(e) => onSelectSubject && onSelectSubject(e.target.value)}
                >
                  <option value="">
                    {loadingSubjects ? 'Đang tải danh sách môn học...' : '-- Chọn môn học --'}
                  </option>
                  {subjects.map((sub) => (
                    <option key={sub.id} value={String(sub.id)}>
                      {sub.code ? `${sub.code} - ${sub.name}` : sub.name}
                    </option>
                  ))}
                </select>
                <span className="qc-select-arrow" aria-hidden="true" />
              </>
            )}
          </div>
        </div>

        {/* Field 2: Chuyên đề / Chương */}
        <div className="qc-form-field">
          <label className="qc-field-label" htmlFor="qc-chapter-select">
            Chuyên đề / Chương
          </label>
          <div className="qc-select-box">
            {readOnly ? (
              <div
                className="qc-select"
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  background: '#F8FAFF',
                  color: '#0B1C30',
                  cursor: 'default',
                }}
              >
                {readOnlyLabels?.chapter || 'Không phân chương'}
              </div>
            ) : (
              <>
                <select
                  id="qc-chapter-select"
                  className="qc-select"
                  value={taxonomy.chapterId}
                  disabled={!taxonomy.subjectId || loadingChapters}
                  onChange={(e) => onSelectChapter && onSelectChapter(e.target.value)}
                >
                  <option value="">
                    {!taxonomy.subjectId
                      ? '-- Vui lòng chọn môn học trước --'
                      : loadingChapters
                        ? 'Đang tải danh sách chương...'
                        : chapters.length === 0
                          ? '-- Môn học chưa có chương --'
                          : '-- Không phân chương --'}
                  </option>
                  {chapters.map((ch) => (
                    <option key={ch.id} value={String(ch.id)}>
                      {ch.name}
                    </option>
                  ))}
                </select>
                <span className="qc-select-arrow" aria-hidden="true" />
              </>
            )}
          </div>
        </div>

        {/* Field 3: Mức độ */}
        <div className="qc-bloom-section">
          <div className="qc-bloom-header">
            <label className="qc-field-label">Mức độ</label>
          </div>

          <div className="qc-bloom-grid">
            {DIFFICULTY_LEVELS.map((level) => {
              const isSelected = taxonomy.difficulty === level.id;
              return (
                <button
                  key={level.id}
                  type="button"
                  disabled={readOnly}
                  className={`qc-bloom-btn ${isSelected ? 'qc-bloom-btn--active' : ''}`}
                  style={readOnly ? { cursor: 'default', opacity: isSelected ? 1 : 0.55 } : undefined}
                  onClick={() => !readOnly && onSelectDifficulty && onSelectDifficulty(level.id)}
                >
                  {level.label}
                </button>
              );
            })}
          </div>
        </div>
      </div>
    </div>
  );
}
