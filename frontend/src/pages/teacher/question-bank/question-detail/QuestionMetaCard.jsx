import React from 'react';
import { IconOverview } from '../../../../components/ui/icons';

/**
 * QuestionMetaCard
 * Thẻ hiển thị thông tin học thuật (Mã câu, Môn học, Chương, Mức độ, Tác giả)
 */
export default function QuestionMetaCard({ question }) {
  return (
    <div className="qd-side-card">
      {/* Header */}
      <div className="qd-side-header">
        <IconOverview width={16.67} height={16.67} color="#0051D5" />
        <h2 className="qd-side-title">Thông tin học thuật</h2>
      </div>

      {/* Rows */}
      <div className="qd-meta-rows-list">
        {/* Row 1: Mã định danh */}
        <div className="qd-meta-row">
          <span className="qd-meta-label">Mã câu:</span>
          <span className="qd-meta-val-bold">{question.code}</span>
        </div>

        {/* Row 2: Môn học */}
        <div className="qd-meta-row">
          <span className="qd-meta-label">Môn học:</span>
          <span className="qd-meta-val-bold">{question.subjectName || 'Chưa phân môn'}</span>
        </div>

        {/* Row 3: Chuyên đề / Chương */}
        <div className="qd-meta-row">
          <span className="qd-meta-label">Chương:</span>
          <span>{question.chapter || 'Không phân chương'}</span>
        </div>

        {/* Row 4: Mức độ */}
        <div className="qd-meta-row">
          <span className="qd-meta-label">Mức độ:</span>
          <span className="qd-bloom-badge">{question.bloom}</span>
        </div>

        {/* Row 5: Tác giả */}
        <div className="qd-meta-row qd-meta-row-author">
          <span className="qd-meta-label">Tác giả:</span>
          <div className="qd-author-details">
            <span className="qd-author-name">{question.author || 'Giảng viên'}</span>
            {question.updatedAt && (
              <span className="qd-author-date">Cập nhật: {question.updatedAt}</span>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
