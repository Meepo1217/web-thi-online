import React from 'react';
import {
  IconArrowLeft,
  IconEye,
  IconCheck,
} from '../../../../components/ui/icons';

/**
 * CreateHeaderActionBar - Thanh điều hướng & Cụm nút hành động chuẩn cho toàn bộ CRUD câu hỏi
 * (Tạo mới / Chỉnh sửa / Chi tiết)
 */
export default function CreateHeaderActionBar({
  title = 'Thêm câu hỏi mới',
  saveLabel = 'Lưu câu hỏi',
  savingLabel = 'Đang lưu...',
  showSaveAndAddAnother = true,
  rightActions = null,
  onBack,
  onCancel,
  onPreview,
  onSaveAndAddAnother,
  onSave,
  isSaving = false,
}) {
  return (
    <div className="qc-header-bar-wrapper">
      <header className="qc-header-bar">
        {/* Left: Back Link + Divider + Page Title */}
        <div className="qc-header-left">
          <button
            type="button"
            className="qc-back-link-btn"
            onClick={onBack}
            title="Quay lại danh sách câu hỏi"
          >
            <span className="qc-back-icon">
              <IconArrowLeft width={12} height={12} color="#45464D" />
            </span>
            <span className="qc-back-text">Quay lại</span>
          </button>

          <span className="qc-header-divider" aria-hidden="true" />

          <div className="qc-title-box">
            <h1 className="qc-page-title">{title}</h1>
          </div>
        </div>

        {/* Right: Action Buttons Group */}
        <div className="qc-header-actions">
          {rightActions ? (
            rightActions
          ) : (
            <>
              {onCancel && (
                <button
                  type="button"
                  className="qc-btn qc-btn--cancel"
                  onClick={onCancel}
                >
                  Hủy
                </button>
              )}

              {onPreview && (
                <button
                  type="button"
                  className="qc-btn qc-btn--preview"
                  onClick={onPreview}
                >
                  <span className="qc-btn-icon">
                    <IconEye width={16} height={11} color="#0B1C30" />
                  </span>
                  <span>Xem trước</span>
                </button>
              )}

              {showSaveAndAddAnother && onSaveAndAddAnother && (
                <button
                  type="button"
                  className="qc-btn qc-btn--secondary-blue"
                  onClick={onSaveAndAddAnother}
                  disabled={isSaving}
                >
                  Lưu & Thêm câu khác
                </button>
              )}

              {onSave && (
                <button
                  type="button"
                  className="qc-btn qc-btn--primary"
                  onClick={onSave}
                  disabled={isSaving}
                >
                  <span className="qc-btn-icon">
                    <IconCheck width={13} height={13} color="#FFFFFF" />
                  </span>
                  <span>{isSaving ? savingLabel : saveLabel}</span>
                </button>
              )}
            </>
          )}
        </div>
      </header>
    </div>
  );
}
