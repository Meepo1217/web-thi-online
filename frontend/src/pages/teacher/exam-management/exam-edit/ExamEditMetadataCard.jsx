import React from 'react';
import { IconFileText } from '../../../../components/ui/icons';

const STATUS_BADGE = {
  published: 'ĐÃ XUẤT BẢN',
  draft: 'BẢN NHÁP',
  archived: 'LƯU TRỮ',
};

/**
 * ExamEditMetadataCard
 * BLOCK 1: OVERVIEW METADATA (đồng bộ đúng các trường trong bảng exams)
 */
export default function ExamEditMetadataCard({
  examInfo,
  onChange,
}) {
  return (
    <section className="ee-card" aria-label="Thông tin chung đề thi">
      {/* Header của Card */}
      <div className="ee-card-header">
        <div className="ee-card-title-group">
          <span className="ee-card-icon-box">
            <IconFileText width={16} height={16} color="#0051D5" />
          </span>
          <h2 className="ee-card-heading">Thông tin chung đề thi</h2>
        </div>

        <span className="ee-badge-status-editing">
          {STATUS_BADGE[examInfo.status] || 'ĐANG CHỈNH SỬA'}
        </span>
      </div>

      {/* Form hàng 1: Tên đề thi & Môn học */}
      <div className="ee-form-row">
        <div className="ee-form-col-title">
          <label htmlFor="exam-edit-title" className="ee-form-label">
            Tên đề thi
          </label>
          <input
            id="exam-edit-title"
            type="text"
            className="ee-input-field"
            placeholder="Nhập tên đề thi..."
            value={examInfo.title || ''}
            onChange={(e) => onChange('title', e.target.value)}
          />
        </div>

        <div className="ee-form-col-subject">
          <label htmlFor="exam-edit-subject" className="ee-form-label">
            Môn học
          </label>
          <input
            id="exam-edit-subject"
            type="text"
            readOnly
            className="ee-input-field"
            style={{ background: '#F8FAFC', color: '#475569' }}
            value={examInfo.subject || 'Chưa phân môn'}
          />
        </div>
      </div>

      {/* Form hàng 2: Thời lượng & Điểm đạt */}
      <div className="ee-form-row">
        <div className="ee-form-col-title">
          <label htmlFor="exam-edit-duration" className="ee-form-label">
            Thời gian làm bài (phút)
          </label>
          <input
            id="exam-edit-duration"
            type="number"
            min="1"
            max="300"
            className="ee-input-field"
            value={examInfo.duration ?? ''}
            onChange={(e) => onChange('duration', e.target.value)}
            onBlur={() => {
              const num = Number(examInfo.duration);
              if (examInfo.duration === '' || Number.isNaN(num) || num < 1) {
                onChange('duration', 45);
              } else if (num > 300) {
                onChange('duration', 300);
              }
            }}
          />
        </div>

        <div className="ee-form-col-subject">
          <label htmlFor="exam-edit-pass-score" className="ee-form-label">
            Điểm đạt (thang 10)
          </label>
          <input
            id="exam-edit-pass-score"
            type="number"
            min="0"
            max="10"
            step="0.5"
            className="ee-input-field"
            value={examInfo.passScore ?? ''}
            onChange={(e) => onChange('passScore', e.target.value)}
            onBlur={() => {
              const num = Number(examInfo.passScore);
              if (examInfo.passScore === '' || Number.isNaN(num)) {
                onChange('passScore', 5);
              } else {
                onChange('passScore', Math.min(10, Math.max(0, num)));
              }
            }}
          />
        </div>
      </div>

      {/* Form hàng 3: Mô tả / Hướng dẫn thí sinh */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', width: '100%' }}>
        <label htmlFor="exam-edit-desc" className="ee-form-label">
          Mô tả / Hướng dẫn thí sinh
        </label>
        <textarea
          id="exam-edit-desc"
          className="ee-textarea-field"
          rows={3}
          placeholder="Mô tả quy chế phòng thi, thời lượng làm bài..."
          value={examInfo.description || ''}
          onChange={(e) => onChange('description', e.target.value)}
        />
      </div>
    </section>
  );
}
