import React, { useRef } from 'react';
import { IconImage } from '../../../../components/ui/icons';

/**
 * CreateStemEditor - Card 1: Soạn thảo / Hiển thị nội dung câu hỏi & Ảnh minh họa từ máy tính
 */
export default function CreateStemEditor({
  stem,
  onChangeStem,
  imageUrl,
  imageName,
  imageSize,
  isUploadingImage = false,
  onUploadImage,
  onRemoveImage,
  readOnly = false,
}) {
  const fileInputRef = useRef(null);
  const charCount = stem ? stem.length : 0;
  const wordCount = stem ? stem.trim().split(/\s+/).filter(Boolean).length : 0;

  const handleOpenFilePicker = () => {
    if (readOnly || isUploadingImage) return;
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
    <div className="qc-card qc-stem-card">
      {/* 1. Card Header */}
      <div className="qc-card-header">
        <div className="qc-card-label">
          <span className="qc-step-badge qc-step-badge--primary">1</span>
          <h2 className="qc-card-title">Nội dung câu hỏi</h2>
          {!readOnly && (
            <span className="qc-required-star" aria-label="Bắt buộc">*</span>
          )}
        </div>
      </div>

      {/* 2. Toolbar chỉ giữ nút thêm ảnh từ máy tính (ẩn ở chế độ chỉ xem) */}
      {!readOnly && (
        <div className="qc-toolbar-wrapper">
          <div className="qc-toolbar">
            <div className="qc-toolbar-group">
              <input
                ref={fileInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                style={{ display: 'none' }}
                onChange={handleFileChange}
              />
              <button
                type="button"
                className="qc-tool-btn qc-tool-btn--highlight"
                title="Tải ảnh minh họa từ máy tính"
                disabled={isUploadingImage}
                onClick={handleOpenFilePicker}
              >
                <IconImage width={14} height={14} color="#0051D5" />
                <span className="qc-formula-text">
                  {isUploadingImage
                    ? 'Đang tải ảnh...'
                    : imageUrl
                      ? 'Đổi ảnh từ máy tính'
                      : 'Thêm ảnh từ máy tính'}
                </span>
              </button>
            </div>
          </div>
        </div>
      )}

      {/* 3. Nội dung câu hỏi */}
      <div className="qc-editable-area">
        {readOnly ? (
          <div
            className="qc-stem-textarea"
            style={{
              minHeight: '88px',
              whiteSpace: 'pre-wrap',
              background: '#F8FAFF',
              color: '#0B1C30',
              cursor: 'default',
            }}
          >
            {stem || 'Chưa có nội dung câu hỏi.'}
          </div>
        ) : (
          <textarea
            className="qc-stem-textarea"
            value={stem}
            onChange={(e) => onChangeStem(e.target.value)}
            placeholder="Nhập nội dung đề bài câu hỏi tại đây..."
            rows={4}
          />
        )}

        {/* Xem trước ảnh đã tải từ máy tính */}
        {imageUrl && (
          readOnly ? (
            <div
              style={{
                marginTop: '14px',
                padding: '14px',
                background: '#F8FAFF',
                border: '1px solid #DCE9FF',
                borderRadius: '8px',
                textAlign: 'center',
              }}
            >
              <img
                src={imageUrl}
                alt={imageName || 'Ảnh minh họa câu hỏi'}
                style={{
                  maxWidth: '100%',
                  maxHeight: '360px',
                  objectFit: 'contain',
                  borderRadius: '6px',
                  background: '#FFFFFF',
                }}
              />
            </div>
          ) : (
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '12px',
                marginTop: '12px',
                padding: '10px 12px',
                background: '#F8FAFF',
                border: '1px solid #DCE9FF',
                borderRadius: '8px',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '12px', minWidth: 0 }}>
                <img
                  src={imageUrl}
                  alt={imageName || 'Ảnh minh họa câu hỏi'}
                  style={{
                    width: '72px',
                    height: '52px',
                    objectFit: 'cover',
                    borderRadius: '6px',
                    border: '1px solid #CBD5E1',
                    background: '#FFFFFF',
                    flexShrink: 0,
                  }}
                />
                <div style={{ minWidth: 0 }}>
                  <div
                    style={{
                      fontSize: '13px',
                      fontWeight: 600,
                      color: '#0B1C30',
                      overflow: 'hidden',
                      textOverflow: 'ellipsis',
                      whiteSpace: 'nowrap',
                    }}
                  >
                    {imageName || 'Ảnh minh họa câu hỏi'}
                  </div>
                  {imageSize && (
                    <div style={{ fontSize: '12px', color: '#64748B', marginTop: '2px' }}>
                      {imageSize}
                    </div>
                  )}
                </div>
              </div>

              <div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexShrink: 0 }}>
                <button
                  type="button"
                  onClick={handleOpenFilePicker}
                  disabled={isUploadingImage}
                  style={{
                    background: 'none',
                    border: 'none',
                    color: '#0051D5',
                    fontSize: '13px',
                    fontWeight: 600,
                    cursor: 'pointer',
                  }}
                >
                  Đổi ảnh khác
                </button>
                <span style={{ color: '#CBD5E1' }}>|</span>
                <button
                  type="button"
                  onClick={onRemoveImage}
                  disabled={isUploadingImage}
                  style={{
                    background: 'none',
                    border: 'none',
                    color: '#DC2626',
                    fontSize: '13px',
                    fontWeight: 600,
                    cursor: 'pointer',
                  }}
                >
                  Xóa ảnh
                </button>
              </div>
            </div>
          )
        )}

        {/* Bottom Information Row */}
        <div className="qc-editor-footer-row">
          <span className="qc-char-counter">
            {wordCount} TỪ • {charCount} KÝ TỰ
          </span>
        </div>
      </div>
    </div>
  );
}
