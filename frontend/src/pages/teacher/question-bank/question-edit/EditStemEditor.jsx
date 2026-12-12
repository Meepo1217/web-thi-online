import React, { useRef } from 'react';
import { IconImage } from '../../../../components/ui/icons';

/**
 * EditStemEditor
 * Card chỉnh sửa nội dung câu hỏi (Phần 1):
 * - Thanh công cụ chỉ giữ nút tải ảnh từ máy tính + bộ đếm ký tự
 * - Textarea nhập nội dung câu hỏi
 * - Xem trước ảnh thật đã tải lên (Đổi ảnh khác, Xóa ảnh)
 */
export default function EditStemEditor({
  stem,
  onChangeStem,
  attachment,
  isUploadingImage = false,
  onUploadImage,
  onRemoveImage,
}) {
  const fileInputRef = useRef(null);

  const handleOpenFilePicker = () => {
    if (isUploadingImage) return;
    fileInputRef.current?.click();
  };

  const handleFileChange = (event) => {
    const file = event.target.files?.[0];
    if (file && onUploadImage) {
      onUploadImage(file);
    }
    event.target.value = '';
  };

  return (
    <div className="qe-card qe-card-stem">
      {/* 1. Header with Badge & Label */}
      <div className="qe-card-header">
        <div className="qe-card-title-wrap">
          <div className="qe-step-badge">1</div>
          <h2 className="qe-card-heading">Nội dung câu hỏi (Đề bài)</h2>
          <span className="qe-badge-required">BẮT BUỘC</span>
        </div>
      </div>

      {/* 2. Toolbar chỉ giữ nút thêm ảnh từ máy tính */}
      <div className="qe-toolbar-container">
        <div className="qe-toolbar-left">
          <input
            ref={fileInputRef}
            type="file"
            accept="image/png,image/jpeg,image/webp,image/gif"
            style={{ display: 'none' }}
            onChange={handleFileChange}
          />
          <button
            type="button"
            className="qe-toolbar-btn qe-toolbar-btn-active"
            style={{ width: 'auto', padding: '0 12px', gap: '6px' }}
            title="Tải ảnh minh họa từ máy tính"
            disabled={isUploadingImage}
            onClick={handleOpenFilePicker}
          >
            <IconImage width={14} height={14} color="#0051D5" />
            <span style={{ fontSize: '13px', fontWeight: 600, color: '#0051D5' }}>
              {isUploadingImage
                ? 'Đang tải ảnh...'
                : attachment?.url
                  ? 'Đổi ảnh từ máy tính'
                  : 'Thêm ảnh từ máy tính'}
            </span>
          </button>
        </div>

        <div className="qe-toolbar-right">
          <span className="qe-char-count">{stem ? stem.length : 0} ký tự</span>
        </div>
      </div>

      {/* 3. Textarea input */}
      <div className="qe-textarea-wrapper">
        <textarea
          className="qe-textarea"
          rows={3}
          value={stem}
          onChange={(e) => onChangeStem(e.target.value)}
          placeholder="Nhập nội dung đề bài câu hỏi tại đây..."
        />
      </div>

      {/* 4. Image Attachment Preview Card */}
      {attachment?.url && (
        <div className="qe-attachment-card">
          <div className="qe-attachment-left">
            <div className="qe-thumb-preview">
              <img
                src={attachment.url}
                alt={attachment.fileName || 'Ảnh minh họa câu hỏi'}
                style={{
                  width: '60px',
                  height: '42px',
                  objectFit: 'cover',
                  borderRadius: '4px',
                  display: 'block',
                }}
              />
            </div>

            <div className="qe-attachment-info">
              <div className="qe-attachment-name">
                {attachment.fileName || 'Ảnh minh họa câu hỏi'}
              </div>
              {attachment.fileSize && (
                <div className="qe-attachment-meta">{attachment.fileSize}</div>
              )}
            </div>
          </div>

          <div className="qe-attachment-actions">
            <button
              type="button"
              className="qe-btn-text"
              disabled={isUploadingImage}
              onClick={handleOpenFilePicker}
            >
              Đổi ảnh khác
            </button>
            <span className="qe-action-separator">|</span>
            <button
              type="button"
              className="qe-btn-text qe-btn-danger-text"
              disabled={isUploadingImage}
              onClick={onRemoveImage}
            >
              Xóa ảnh
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
