import React from 'react';
import { IconBookmark, IconChevronDown } from '../../../../components/ui/icons';
import { DIFFICULTY_LEVELS } from './questionEditData';

/**
 * EditTaxonomySidebar
 * Card phân loại học thuật (Cột phải): chỉ giữ Môn học, Chương và Mức độ
 * Truy vấn trực tiếp từ API CSDL và cho phép đổi sang Môn/Chương khác khi lưu.
 */
export default function EditTaxonomySidebar({
  taxonomy,
  subjects = [],
  chapters = [],
  loadingSubjects = false,
  loadingChapters = false,
  onSelectSubject,
  onSelectChapter,
  onSelectDifficulty,
}) {
  return (
    <div className="qe-card qe-card-sidebar">
      {/* Header */}
      <div className="qe-sidebar-card-header">
        <div className="qe-sidebar-header-left">
          <div className="qe-icon-box-primary">
            <IconBookmark width={16} height={16} color="#0051D5" />
          </div>
          <h2 className="qe-sidebar-heading">Phân loại học thuật</h2>
        </div>
      </div>

      <div className="qe-sidebar-body">
        {/* 1. Môn học */}
        <div className="qe-form-group">
          <label className="qe-field-label" htmlFor="qe-subject-select">
            MÔN HỌC
          </label>
          <div className="qe-select-wrapper">
            <select
              id="qe-subject-select"
              className="qe-select-input"
              value={taxonomy.subjectId}
              disabled={loadingSubjects}
              onChange={(e) => onSelectSubject(e.target.value)}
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
            <div className="qe-select-arrow">
              <IconChevronDown width={12} height={12} color="#76777D" />
            </div>
          </div>
        </div>

        {/* 2. Chương / Chuyên đề */}
        <div className="qe-form-group">
          <label className="qe-field-label" htmlFor="qe-chapter-select">
            CHƯƠNG / CHUYÊN ĐỀ
          </label>
          <div className="qe-select-wrapper">
            <select
              id="qe-chapter-select"
              className="qe-select-input"
              value={taxonomy.chapterId}
              disabled={!taxonomy.subjectId || loadingChapters}
              onChange={(e) => onSelectChapter(e.target.value)}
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
            <div className="qe-select-arrow">
              <IconChevronDown width={12} height={12} color="#76777D" />
            </div>
          </div>
        </div>

        {/* 3. Mức độ */}
        <div className="qe-form-group">
          <label className="qe-field-label">MỨC ĐỘ</label>
          <div className="qe-bloom-grid">
            {DIFFICULTY_LEVELS.map((level) => {
              const isActive = taxonomy.difficulty === level.id;
              return (
                <button
                  key={level.id}
                  type="button"
                  className={`qe-bloom-btn ${isActive ? 'is-bloom-active' : ''}`}
                  onClick={() => onSelectDifficulty(level.id)}
                >
                  {isActive && <span className="qe-bloom-dot" />}
                  <span>{level.label}</span>
                </button>
              );
            })}
          </div>
        </div>
      </div>
    </div>
  );
}
