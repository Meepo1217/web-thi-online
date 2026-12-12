import React, { useState, useEffect } from 'react';
import {
  IconDownload,
  IconFileText,
  IconExcel,
  IconShuffle,
} from '../../../../components/ui/icons';
import { examService } from '../../../../services/examService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import '../../../../components/ui/import-file-modal.css';

/**
 * ExportExamModal
 * Modal xuất Đề thi đã tạo ra Word (.docx) hoặc Excel (.xlsx),
 * hỗ trợ trộn thành nhiều mã đề (101, 102, 103...) kèm bảng đáp án tổng hợp cuối file.
 */
export default function ExportExamModal({
  isOpen,
  onClose,
  exam = null,
  onExportSuccess,
}) {
  const [format, setFormat] = useState('docx'); // 'docx' | 'xlsx'
  const [variantCount, setVariantCount] = useState(1);
  const [shuffleQuestions, setShuffleQuestions] = useState(false);
  const [shuffleAnswers, setShuffleAnswers] = useState(false);
  const [includeAnswerKey, setIncludeAnswerKey] = useState(true);
  const [isExporting, setIsExporting] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  useEffect(() => {
    if (!isOpen) return;
    setFormat('docx');
    setVariantCount(1);
    setShuffleQuestions(false);
    setShuffleAnswers(false);
    setIncludeAnswerKey(true);
    setErrorMsg('');
    setIsExporting(false);
  }, [isOpen, exam?.id]);

  if (!isOpen || !exam?.id) return null;

  const handleVariantChange = (nextCount) => {
    const count = Number(nextCount) || 1;
    setVariantCount(count);
    if (count > 1) {
      setShuffleQuestions(true);
      setShuffleAnswers(true);
    }
  };

  const handleExport = async () => {
    setErrorMsg('');
    setIsExporting(true);
    try {
      const params = {
        variant_count: variantCount,
        shuffle_questions: shuffleQuestions ? 1 : 0,
        shuffle_answers: shuffleAnswers ? 1 : 0,
        include_answer_key: includeAnswerKey ? 1 : 0,
      };

      const filename =
        format === 'xlsx'
          ? await examService.exportExcel(exam.id, params)
          : await examService.exportWord(exam.id, params);

      onExportSuccess?.(filename);
      onClose();
    } catch (error) {
      let msg = getApiErrorMessage(error, 'Không thể xuất file đề thi. Vui lòng thử lại.');
      // Khi responseType là 'blob', lỗi JSON 422 cần đọc từ Blob text
      if (error?.response?.data instanceof Blob) {
        try {
          const text = await error.response.data.text();
          const parsed = JSON.parse(text);
          if (parsed?.message) msg = parsed.message;
        } catch {
          // giữ fallback msg
        }
      }
      setErrorMsg(msg);
    } finally {
      setIsExporting(false);
    }
  };

  return (
    <div className="ee-modal-backdrop" onClick={onClose} role="dialog" aria-modal="true">
      <div
        className="ee-modal-container ee-import-modal-container"
        onClick={(e) => e.stopPropagation()}
        style={{ maxWidth: '560px' }}
      >
        <div className="ee-modal-header">
          <div className="ee-modal-header-left">
            <h2 className="ee-modal-title">Xuất đề thi ra Word / Excel</h2>
            <div className="ee-modal-subrow">
              <span className="ee-modal-badge">{exam.code || `EX-${exam.id}`}</span>
              <span className="ee-modal-subtext">{exam.title || 'Đề thi trắc nghiệm'}</span>
            </div>
          </div>

          <button
            type="button"
            className="ee-modal-close-btn"
            onClick={onClose}
            aria-label="Đóng"
          >
            ✕
          </button>
        </div>

        <div className="ee-import-modal-body" style={{ gap: '14px' }}>
          {errorMsg && (
            <div className="ee-import-error-banner">
              <span>⚠️</span>
              <span>{errorMsg}</span>
            </div>
          )}

          {/* 1. Định dạng xuất */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
            <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#1E293B' }}>
              1. Chọn định dạng file xuất
            </label>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, minmax(0, 1fr))', gap: '10px' }}>
              <button
                type="button"
                onClick={() => setFormat('docx')}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '10px',
                  padding: '12px',
                  borderRadius: '10px',
                  border: format === 'docx' ? '2px solid #0051D5' : '1px solid #CBD5E1',
                  background: format === 'docx' ? '#EFF4FF' : '#FFFFFF',
                  cursor: 'pointer',
                  textAlign: 'left',
                }}
              >
                <IconFileText width={22} height={22} color="#0051D5" />
                <div>
                  <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#0B1C30' }}>
                    Word (.docx)
                  </div>
                  <div style={{ fontSize: '11.5px', color: '#64748B' }}>
                    Chuẩn in phát giấy + bảng đáp án
                  </div>
                </div>
              </button>

              <button
                type="button"
                onClick={() => setFormat('xlsx')}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '10px',
                  padding: '12px',
                  borderRadius: '10px',
                  border: format === 'xlsx' ? '2px solid #059669' : '1px solid #CBD5E1',
                  background: format === 'xlsx' ? '#ECFDF5' : '#FFFFFF',
                  cursor: 'pointer',
                  textAlign: 'left',
                }}
              >
                <IconExcel width={22} height={22} color="#059669" />
                <div>
                  <div style={{ fontSize: '13.5px', fontWeight: 700, color: '#0B1C30' }}>
                    Excel (.xlsx)
                  </div>
                  <div style={{ fontSize: '11.5px', color: '#64748B' }}>
                    Mỗi mã đề 1 sheet dữ liệu chuẩn
                  </div>
                </div>
              </button>
            </div>
          </div>

          {/* 2. Số mã đề cần trộn khi xuất */}
          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: '6px',
              padding: '12px',
              background: '#F8FAFF',
              border: '1px solid #DCE9FF',
              borderRadius: '10px',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <IconShuffle width={14} height={14} color="#0051D5" />
              <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#1E293B' }}>
                2. Số mã đề cần trộn khi xuất file
              </label>
            </div>
            <select
              value={variantCount}
              onChange={(e) => handleVariantChange(e.target.value)}
              style={{
                width: '100%',
                height: '38px',
                padding: '0 10px',
                borderRadius: '8px',
                border: '1px solid #CBD5E1',
                background: '#FFFFFF',
                fontSize: '13.5px',
                color: '#0B1C30',
              }}
            >
              <option value={1}>1 đề gốc (không tách nhiều mã đề)</option>
              <option value={2}>2 mã đề xáo trộn (Mã đề 101, 102)</option>
              <option value={3}>3 mã đề xáo trộn (Mã đề 101 - 103)</option>
              <option value={4}>4 mã đề xáo trộn (Mã đề 101 - 104)</option>
              <option value={6}>6 mã đề xáo trộn (Mã đề 101 - 106)</option>
              <option value={8}>8 mã đề xáo trộn (Mã đề 101 - 108)</option>
            </select>
          </div>

          {/* 3. Tùy chọn xáo trộn & bảng đáp án */}
          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: '8px',
              padding: '12px',
              border: '1px solid #E2E8F0',
              borderRadius: '10px',
            }}
          >
            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px', cursor: 'pointer' }}>
              <input
                type="checkbox"
                checked={shuffleQuestions}
                onChange={(e) => setShuffleQuestions(e.target.checked)}
              />
              <span>Xáo trộn thứ tự câu hỏi giữa các mã đề</span>
            </label>

            <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px', cursor: 'pointer' }}>
              <input
                type="checkbox"
                checked={shuffleAnswers}
                onChange={(e) => setShuffleAnswers(e.target.checked)}
              />
              <span>Xáo trộn thứ tự 4 đáp án A, B, C, D</span>
            </label>

            {format === 'docx' && (
              <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px', cursor: 'pointer' }}>
                <input
                  type="checkbox"
                  checked={includeAnswerKey}
                  onChange={(e) => setIncludeAnswerKey(e.target.checked)}
                />
                <span>Kèm trang Bảng đáp án tổng hợp tất cả mã đề ở cuối file Word</span>
              </label>
            )}
          </div>
        </div>

        <div className="ee-modal-footer">
          <div className="ee-modal-footer-hint">
            <span>
              Xuất {variantCount > 1 ? `${variantCount} mã đề` : '1 đề thi'} định dạng{' '}
              <strong>{format.toUpperCase()}</strong>
            </span>
          </div>

          <div className="ee-modal-footer-actions">
            <button
              type="button"
              className="ee-modal-btn-cancel"
              disabled={isExporting}
              onClick={onClose}
            >
              Đóng
            </button>
            <button
              type="button"
              className="ee-modal-btn-submit"
              disabled={isExporting}
              onClick={handleExport}
            >
              <IconDownload width={14} height={14} color="#FFFFFF" />
              <span>{isExporting ? 'Đang xuất file...' : 'Tải file xuống'}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
