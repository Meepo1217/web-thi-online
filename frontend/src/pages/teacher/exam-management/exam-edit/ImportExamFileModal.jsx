import React, { useState, useRef, useEffect } from 'react';
import {
  IconUpload,
  IconFileText,
  IconExcel,
  IconTrash,
  IconDownload,
} from '../../../../components/ui/icons';
import { templateService } from '../../../../services/templateService';
import { questionService } from '../../../../services/questionService';
import { examService } from '../../../../services/examService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import '../../../../components/ui/import-file-modal.css';

/**
 * ImportExamFileModal
 * Popup nhập câu hỏi từ file Excel (.xlsx, .xls) nối trực tiếp Backend API:
 * - Ngân hàng câu hỏi: POST /api/v1/teacher/questions/import-excel
 * - Chỉnh sửa đề thi: POST /api/v1/teacher/exams/{exam}/import-excel
 * Hỗ trợ tải 4 file mẫu chuẩn Excel/Word và hiển thị chi tiết lỗi từng dòng Excel nếu sai định dạng.
 */
export default function ImportExamFileModal({
  isOpen,
  onClose,
  onImportSuccess,
  title = 'Nhập câu hỏi từ file Excel / Word',
  subtitle = 'Hỗ trợ file Excel (.xlsx, .xls) và Word (.docx) theo đúng khung mẫu chuẩn',
  badgeText = 'Nhập Excel / Word tự động',
  targetName = 'đề thi',
  templateType = 'exam', // 'questions' | 'exam'
  subjectId = null,
  chapterId = null,
  examId = null,
}) {
  const [file, setFile] = useState(null);
  const [isDragging, setIsDragging] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [uploadError, setUploadError] = useState(null);
  const [rowErrors, setRowErrors] = useState([]);
  const [downloadingFormat, setDownloadingFormat] = useState(null);

  // Chọn Môn học & Chương lưu câu hỏi khi ở Ngân hàng câu hỏi
  const [subjects, setSubjects] = useState([]);
  const [chapters, setChapters] = useState([]);
  const [selectedSubjectId, setSelectedSubjectId] = useState('');
  const [selectedChapterId, setSelectedChapterId] = useState('');
  const [isLoadingChapters, setIsLoadingChapters] = useState(false);

  const fileInputRef = useRef(null);

  const isQuestionBankMode = templateType === 'questions';

  useEffect(() => {
    if (!isOpen) return;

    setFile(null);
    setIsDragging(false);
    setIsSubmitting(false);
    setUploadError(null);
    setRowErrors([]);
    setDownloadingFormat(null);

    const initialSubject =
      subjectId && /^\d+$/.test(String(subjectId)) ? String(subjectId) : '';
    const initialChapter =
      chapterId && /^\d+$/.test(String(chapterId)) ? String(chapterId) : '';
    setSelectedSubjectId(initialSubject);
    setSelectedChapterId(initialChapter);

    if (!isQuestionBankMode) return;

    let active = true;
    subjectService
      .getSubjects({ per_page: 100 })
      .then((res) => {
        if (!active) return;
        const rows = Array.isArray(res?.data) ? res.data : [];
        setSubjects(rows);
        if (!initialSubject && rows.length > 0) {
          setSelectedSubjectId(String(rows[0].id));
        }
      })
      .catch(() => {
        if (active) setSubjects([]);
      });

    return () => {
      active = false;
    };
  }, [isOpen, isQuestionBankMode, subjectId, chapterId]);

  // Tải danh sách chương theo môn học đã chọn (Ngân hàng câu hỏi)
  useEffect(() => {
    if (!isOpen || !isQuestionBankMode || !selectedSubjectId) {
      setChapters([]);
      return;
    }

    let active = true;
    setIsLoadingChapters(true);
    subjectService
      .getChapters(Number(selectedSubjectId))
      .then((res) => {
        if (!active) return;
        const rows = Array.isArray(res?.data) ? res.data : [];
        setChapters(rows);
        setSelectedChapterId((prev) =>
          rows.some((ch) => String(ch.id) === String(prev)) ? prev : ''
        );
      })
      .catch(() => {
        if (active) setChapters([]);
      })
      .finally(() => {
        if (active) setIsLoadingChapters(false);
      });

    return () => {
      active = false;
    };
  }, [isOpen, isQuestionBankMode, selectedSubjectId]);

  if (!isOpen) return null;

  const handleDownloadTemplate = async (format) => {
    setUploadError(null);
    setRowErrors([]);
    setDownloadingFormat(format);
    try {
      await templateService.downloadTemplate(templateType, format);
    } catch (error) {
      setUploadError(
        getApiErrorMessage(error, `Không thể tải file mẫu (.${format}). Vui lòng thử lại.`)
      );
    } finally {
      setDownloadingFormat(null);
    }
  };

  // Kiểm tra file người dùng chọn
  const handleFileProcess = (selectedFile) => {
    if (!selectedFile) return;

    const fileName = selectedFile.name.toLowerCase();
    const isExcel = fileName.endsWith('.xlsx') || fileName.endsWith('.xls');
    const isWord = fileName.endsWith('.docx');

    if (!isExcel && !isWord) {
      if (fileName.endsWith('.doc')) {
        setUploadError('Định dạng .doc cũ chưa được hỗ trợ. Vui lòng lưu file sang Word (.docx) hoặc Excel (.xlsx).');
      } else {
        setUploadError('Định dạng tệp không được hỗ trợ. Vui lòng chọn file Excel (.xlsx, .xls) hoặc Word (.docx).');
      }
      setRowErrors([]);
      setFile(null);
      return;
    }

    if (selectedFile.size > 10 * 1024 * 1024) {
      setUploadError('Dung lượng file vượt quá giới hạn 10MB.');
      setRowErrors([]);
      setFile(null);
      return;
    }

    setUploadError(null);
    setRowErrors([]);
    setFile(selectedFile);
  };

  const handleInputChange = (e) => {
    const f = e.target.files?.[0];
    if (f) handleFileProcess(f);
    e.target.value = '';
  };

  const handleDragOver = (e) => {
    e.preventDefault();
    setIsDragging(true);
  };

  const handleDragLeave = (e) => {
    e.preventDefault();
    setIsDragging(false);
  };

  const handleDrop = (e) => {
    e.preventDefault();
    setIsDragging(false);
    const f = e.dataTransfer.files?.[0];
    if (f) handleFileProcess(f);
  };

  // Gửi file thật lên Laravel Backend để đọc, validate & lưu CSDL
  const handleConfirmImport = async () => {
    if (!file) return;

    setUploadError(null);
    setRowErrors([]);

    if (isQuestionBankMode && !selectedSubjectId) {
      setUploadError('Vui lòng chọn Môn học để lưu câu hỏi.');
      return;
    }

    if (!isQuestionBankMode && !examId) {
      setUploadError('Không xác định được đề thi cần nhập câu hỏi.');
      return;
    }

    const isWordFile = file.name.toLowerCase().endsWith('.docx');

    setIsSubmitting(true);
    try {
      let response;
      if (isQuestionBankMode) {
        const importFn = isWordFile ? questionService.importWord : questionService.importExcel;
        response = await importFn({
          file,
          subjectId: Number(selectedSubjectId),
          chapterId: selectedChapterId ? Number(selectedChapterId) : null,
          mode: 'append',
        });
      } else {
        const importFn = isWordFile ? examService.importWord : examService.importExcel;
        response = await importFn(examId, {
          file,
          mode: 'append',
        });
      }

      const payload = response?.data || {};
      onImportSuccess?.({
        importedCount: payload.imported_count ?? 0,
        replacedCount: payload.replaced_count ?? 0,
        questions: payload.questions || [],
        exam: payload.exam || null,
        mode: 'append',
        fileName: file.name,
        message: response?.message,
      });
      onClose();
    } catch (error) {
      const apiErrors = error?.response?.data?.errors;
      if (apiErrors && typeof apiErrors === 'object') {
        const flattened = Object.values(apiErrors)
          .flat()
          .filter((msg) => typeof msg === 'string' && msg.trim() !== '');

        if (flattened.length > 1) {
          setUploadError(`Phát hiện ${flattened.length} lỗi dữ liệu trong file Excel. Vui lòng sửa rồi tải lại:`);
          setRowErrors(flattened);
        } else if (flattened.length === 1) {
          setUploadError(flattened[0]);
        } else {
          setUploadError(getApiErrorMessage(error, 'Không thể nhập file Excel.'));
        }
      } else {
        setUploadError(getApiErrorMessage(error, 'Không thể nhập file Excel. Vui lòng thử lại.'));
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const formatFileSize = (bytes) => {
    if (!bytes) return '0 KB';
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  };

  return (
    <div className="ee-modal-backdrop" onClick={onClose} role="dialog" aria-modal="true">
      <div
        className="ee-modal-container ee-import-modal-container"
        onClick={(e) => e.stopPropagation()}
        aria-labelledby="import-file-title"
      >
        {/* 1. MODAL HEADER */}
        <div className="ee-modal-header">
          <div className="ee-modal-header-left">
            <h2 id="import-file-title" className="ee-modal-title">
              {title}
            </h2>
            <div className="ee-modal-subrow">
              <span className="ee-modal-badge">{badgeText}</span>
              <span className="ee-modal-subtext">{subtitle}</span>
            </div>
          </div>

          <button
            type="button"
            className="ee-modal-close-btn"
            onClick={onClose}
            aria-label="Đóng popup"
            title="Đóng popup"
          >
            ✕
          </button>
        </div>

        {/* 2. MODAL BODY */}
        <div className="ee-import-modal-body">
          {/* Chọn Môn & Chương đích khi nhập vào Ngân hàng câu hỏi */}
          {isQuestionBankMode && (
            <div
              style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(2, minmax(0, 1fr))',
                gap: '10px',
                padding: '10px 12px',
                background: '#F8FAFF',
                border: '1px solid #DCE9FF',
                borderRadius: '10px',
              }}
            >
              <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', minWidth: 0 }}>
                <label style={{ fontSize: '12px', fontWeight: 700, color: '#1E293B' }}>
                  Môn học <span style={{ color: '#DC2626' }}>*</span>
                </label>
                <select
                  value={selectedSubjectId}
                  onChange={(e) => {
                    setSelectedSubjectId(e.target.value);
                    setSelectedChapterId('');
                  }}
                  style={{
                    width: '100%',
                    maxWidth: '100%',
                    minWidth: 0,
                    boxSizing: 'border-box',
                    height: '36px',
                    padding: '0 10px',
                    borderRadius: '8px',
                    border: '1px solid #CBD5E1',
                    background: '#FFFFFF',
                    fontSize: '13px',
                    color: '#0B1C30',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                  }}
                >
                  <option value="">-- Chọn môn học --</option>
                  {subjects.map((sub) => (
                    <option key={sub.id} value={String(sub.id)}>
                      {sub.code ? `${sub.code} - ${sub.name}` : sub.name}
                    </option>
                  ))}
                </select>
              </div>

              <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', minWidth: 0 }}>
                <label style={{ fontSize: '12px', fontWeight: 700, color: '#1E293B' }}>
                  Chương
                </label>
                <select
                  value={selectedChapterId}
                  disabled={!selectedSubjectId || isLoadingChapters}
                  onChange={(e) => setSelectedChapterId(e.target.value)}
                  style={{
                    width: '100%',
                    maxWidth: '100%',
                    minWidth: 0,
                    boxSizing: 'border-box',
                    height: '36px',
                    padding: '0 10px',
                    borderRadius: '8px',
                    border: '1px solid #CBD5E1',
                    background: !selectedSubjectId ? '#F1F5F9' : '#FFFFFF',
                    fontSize: '13px',
                    color: '#0B1C30',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                  }}
                >
                  <option value="">
                    {isLoadingChapters ? 'Đang tải chương...' : '-- Không gắn chương --'}
                  </option>
                  {chapters.map((ch) => (
                    <option key={ch.id} value={String(ch.id)}>
                      {ch.name}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          )}

          {/* Vùng Dropzone tải file */}
          <div
            className={`ee-upload-dropzone ${isDragging ? 'is-dragging' : ''} ${file ? 'has-file' : ''}`}
            onDragOver={handleDragOver}
            onDragLeave={handleDragLeave}
            onDrop={handleDrop}
            onClick={() => fileInputRef.current?.click()}
          >
            <input
              type="file"
              ref={fileInputRef}
              onChange={handleInputChange}
              accept=".xlsx,.xls,.docx"
              style={{ display: 'none' }}
            />

            {!file ? (
              <div className="ee-dropzone-content">
                <div className="ee-dropzone-icon-circle">
                  <IconUpload width={28} height={28} color="#0051D5" />
                </div>
                <h3 className="ee-dropzone-title">
                  Kéo thả file Excel / Word vào đây, hoặc{' '}
                  <span className="ee-dropzone-browse">chọn từ máy tính</span>
                </h3>
                <p className="ee-dropzone-desc">
                  Định dạng hỗ trợ: <strong>.XLSX, .XLS, .DOCX</strong> theo khung mẫu chuẩn (tối đa 10MB)
                </p>
                <div className="ee-dropzone-tags">
                  <span className="ee-file-tag">Excel (.xlsx)</span>
                  <span className="ee-file-tag">Word (.docx)</span>
                </div>
              </div>
            ) : (
              <div className="ee-dropzone-file-preview" onClick={(e) => e.stopPropagation()}>
                <div className="ee-preview-left">
                  <div className="ee-preview-file-icon">
                    {file.name.toLowerCase().endsWith('.docx') ? (
                      <IconFileText width={28} height={28} color="#0051D5" />
                    ) : (
                      <IconExcel width={28} height={28} color="#059669" />
                    )}
                  </div>
                  <div className="ee-preview-meta">
                    <span className="ee-preview-filename" title={file.name}>
                      {file.name}
                    </span>
                    <span className="ee-preview-filesize">{formatFileSize(file.size)}</span>
                  </div>
                </div>

                <div className="ee-preview-right">
                  <button
                    type="button"
                    className="ee-preview-btn-change"
                    disabled={isSubmitting}
                    onClick={() => fileInputRef.current?.click()}
                  >
                    Đổi file khác
                  </button>
                  <button
                    type="button"
                    className="ee-preview-btn-remove"
                    disabled={isSubmitting}
                    onClick={() => {
                      setFile(null);
                      setUploadError(null);
                      setRowErrors([]);
                    }}
                    title="Xóa file đã chọn"
                  >
                    <IconTrash width={15} height={15} color="#BA1A1A" />
                  </button>
                </div>
              </div>
            )}
          </div>

          {/* Hiển thị lỗi định dạng / lỗi chi tiết từng dòng Excel */}
          {uploadError && (
            <div
              className="ee-import-error-banner"
              style={{ flexDirection: 'column', alignItems: 'flex-start', gap: '6px' }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontWeight: 600 }}>
                <span>⚠️</span>
                <span>{uploadError}</span>
              </div>
              {rowErrors.length > 0 && (
                <ul
                  style={{
                    margin: '4px 0 0 20px',
                    padding: 0,
                    maxHeight: '140px',
                    overflowY: 'auto',
                    width: 'calc(100% - 20px)',
                    fontSize: '12.5px',
                    lineHeight: 1.5,
                  }}
                >
                  {rowErrors.map((msg, idx) => (
                    <li key={idx}>{msg}</li>
                  ))}
                </ul>
              )}
            </div>
          )}

          {/* Tải file mẫu chuẩn */}
          <div className="ee-import-templates-row">
            <span className="ee-templates-label">Chưa có file mẫu chuẩn?</span>
            <div className="ee-templates-links">
              <button
                type="button"
                className="ee-template-btn"
                disabled={downloadingFormat !== null}
                onClick={() => handleDownloadTemplate('docx')}
              >
                <IconDownload width={12} height={12} color="#0051D5" />
                <span>
                  {downloadingFormat === 'docx'
                    ? 'Đang tải Word mẫu...'
                    : 'Tải file Word mẫu (.docx)'}
                </span>
              </button>
              <button
                type="button"
                className="ee-template-btn"
                disabled={downloadingFormat !== null}
                onClick={() => handleDownloadTemplate('xlsx')}
              >
                <IconDownload width={12} height={12} color="#059669" />
                <span>
                  {downloadingFormat === 'xlsx'
                    ? 'Đang tải Excel mẫu...'
                    : 'Tải file Excel mẫu (.xlsx)'}
                </span>
              </button>
            </div>
          </div>
        </div>

        {/* 3. MODAL FOOTER */}
        <div className="ee-modal-footer">
          <div className="ee-modal-footer-hint">
            <span>
              {file
                ? `Đã chọn "${file.name}" — nhấn xác nhận để đọc và lưu vào CSDL`
                : 'Vui lòng chọn hoặc kéo thả file Excel (.xlsx) hoặc Word (.docx) để tiếp tục'}
            </span>
          </div>

          <div className="ee-modal-footer-actions">
            <button
              type="button"
              className="ee-modal-btn-cancel"
              disabled={isSubmitting}
              onClick={onClose}
            >
              Hủy bỏ
            </button>

            <button
              type="button"
              className="ee-modal-btn-submit"
              disabled={!file || isSubmitting || (isQuestionBankMode && !selectedSubjectId)}
              onClick={handleConfirmImport}
            >
              <IconUpload width={15} height={15} color="#FFFFFF" />
              <span>
                {isSubmitting ? 'Đang nhập dữ liệu...' : `Xác nhận nhập vào ${targetName}`}
              </span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
