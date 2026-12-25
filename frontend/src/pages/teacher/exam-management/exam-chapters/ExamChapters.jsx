import React, { useState, useEffect, useCallback } from 'react';
import { useParams, useNavigate, useLocation } from 'react-router-dom';
import SubjectBreadcrumb from '../../question-bank/subject-chapters/SubjectBreadcrumb';
import SubjectHeaderCard from '../../question-bank/subject-chapters/SubjectHeaderCard';
import ChapterCard from '../../question-bank/subject-chapters/ChapterCard';
import AddChapterDottedButton from '../../question-bank/subject-chapters/AddChapterDottedButton';
import SingleInputModal from '../../../../components/ui/SingleInputModal';
import { IconFolder } from '../../../../components/ui/icons';
import {
  subjectService,
  mapChapterToCard,
} from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import '../../question-bank/subject-chapters/subject-chapters.css';

/**
 * ExamChapters - Màn hình Quản lý Chương / Chuyên đề đề thi của Môn học (Level 2)
 * Route: /teacher/exams/:subjectId
 */
export default function ExamChapters() {
  const { subjectId } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const portalPrefix = usePortalPrefix();

  const [subjectData, setSubjectData] = useState({
    subjectId,
    code: location.state?.subjectCode || '',
    title: location.state?.subjectTitle || 'Chi tiết môn học',
    description: '',
    statusTag: '',
    totalExams: 0,
  });

  const [chapters, setChapters] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [feedback, setFeedback] = useState(null);

  const [modalConfig, setModalConfig] = useState({
    isOpen: false,
    title: '',
    subtitle: '',
    label: '',
    placeholder: '',
    defaultValue: '',
    confirmText: 'Xác nhận',
    iconType: 'folder',
    actionType: null, // 'ADD_CHAPTER' | 'EDIT_CHAPTER' | 'EDIT_SUBJECT'
    targetData: null,
  });

  const fetchSubjectAndChapters = useCallback(async () => {
    if (!subjectId) return;
    setIsLoading(true);
    setFeedback(null);
    try {
      const response = await subjectService.getSubjectDetail(subjectId);
      const detail = response?.data;
      if (detail) {
        setSubjectData({
          subjectId: detail.id,
          code: detail.code,
          title: detail.name,
          description: detail.description || 'Chưa có mô tả cho môn học này.',
          statusTag: `${detail.chapters_count ?? 0} CHƯƠNG`,
          totalExams: detail.exams_count ?? 0,
        });
        const chapterList = Array.isArray(detail.chapters) ? detail.chapters : [];
        setChapters(chapterList.map(mapChapterToCard));
      }
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tải thông tin môn học và danh sách chương.'),
      });
    } finally {
      setIsLoading(false);
    }
  }, [subjectId]);

  useEffect(() => {
    fetchSubjectAndChapters();
  }, [fetchSubjectAndChapters]);

  const handleOpenChapter = (chapter) => {
    navigate(`${portalPrefix}/exams/${subjectData.subjectId}/chapters/${chapter.id}`, {
      state: {
        chapterId: chapter.id,
        chapterTitle: chapter.title,
        subjectTitle: subjectData.title,
      },
    });
  };

  const handleAddChapter = () => {
    setModalConfig({
      isOpen: true,
      title: 'Thêm chương mới',
      subtitle: `Thêm chương phân loại đề thi vào môn ${subjectData.title}`,
      label: 'TÊN CHƯƠNG HỌC MỚI',
      placeholder: 'Ví dụ: Chương 1: Khái niệm cơ bản',
      defaultValue: '',
      confirmText: 'Thêm chương',
      cancelText: 'Hủy bỏ',
      iconType: 'plus',
      actionType: 'ADD_CHAPTER',
      targetData: null,
    });
  };

  const handleEditChapter = (chapter) => {
    setModalConfig({
      isOpen: true,
      title: 'Chỉnh sửa tên chương',
      subtitle: 'Cập nhật lại tiêu đề chương trong kho đề thi',
      label: 'TÊN CHƯƠNG HỌC',
      placeholder: 'Nhập tên chương học...',
      defaultValue: chapter.title,
      confirmText: 'Lưu thay đổi',
      cancelText: 'Hủy bỏ',
      iconType: 'edit',
      actionType: 'EDIT_CHAPTER',
      targetData: chapter,
    });
  };

  const handleEditSubject = () => {
    setModalConfig({
      isOpen: true,
      title: 'Đổi tên môn học',
      subtitle: `Cập nhật thông tin tiêu đề cho mã môn ${subjectData.code}`,
      label: 'TÊN MÔN HỌC',
      placeholder: 'Ví dụ: Lập trình Web Nâng cao',
      defaultValue: subjectData.title,
      confirmText: 'Lưu thay đổi',
      cancelText: 'Hủy bỏ',
      iconType: 'edit',
      actionType: 'EDIT_SUBJECT',
      targetData: null,
    });
  };

  const handleDeleteChapter = async (chapter) => {
    if (!window.confirm(`Bạn có chắc chắn muốn xóa "${chapter.title}"?`)) {
      return;
    }

    setFeedback(null);
    try {
      await subjectService.deleteChapter(chapter.id);
      setChapters((prev) => prev.filter((c) => c.id !== chapter.id));
      setFeedback({
        type: 'success',
        message: `Đã xóa "${chapter.title}" thành công.`,
      });
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể xóa chương học.'),
      });
    }
  };

  const handleSubjectSettings = () => {
    alert(`Cài đặt ma trận đề và phân quyền giáo viên môn: ${subjectData.title}`);
  };

  const handleModalConfirm = async (inputValue) => {
    const trimmed = inputValue.trim();
    if (!trimmed) return;

    setFeedback(null);
    try {
      if (modalConfig.actionType === 'ADD_CHAPTER') {
        const response = await subjectService.createChapter(subjectId, { name: trimmed });
        const created = mapChapterToCard(response.data);
        setChapters((prev) => [...prev, created]);
        setFeedback({ type: 'success', message: `Đã thêm chương "${created.title}".` });
      } else if (modalConfig.actionType === 'EDIT_CHAPTER') {
        const response = await subjectService.updateChapter(modalConfig.targetData.id, {
          name: trimmed,
        });
        const updated = mapChapterToCard(response.data);
        setChapters((prev) => prev.map((c) => (c.id === updated.id ? updated : c)));
        setFeedback({ type: 'success', message: 'Đã cập nhật tên chương.' });
      } else if (modalConfig.actionType === 'EDIT_SUBJECT') {
        const response = await subjectService.updateSubject(subjectId, { name: trimmed });
        setSubjectData((prev) => ({
          ...prev,
          title: response?.data?.name || trimmed,
        }));
        setFeedback({ type: 'success', message: 'Đã cập nhật tên môn học.' });
      }
      setModalConfig((prev) => ({ ...prev, isOpen: false }));
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Thao tác thất bại, vui lòng kiểm tra lại.'),
      });
    }
  };

  const handleModalClose = () => {
    setModalConfig((prev) => ({ ...prev, isOpen: false }));
  };

  return (
    <div className="sc-page-container">
      {/* 1. Wireframe Breadcrumbs */}
      <SubjectBreadcrumb
        subjectTitle={subjectData.title}
        statusTag={subjectData.statusTag}
        rootLabel="Quản lý đề thi"
        rootPath={`${portalPrefix}/exams`}
      />

      {feedback && (
        <div
          style={{
            padding: '12px 16px',
            borderRadius: '10px',
            marginBottom: '16px',
            fontSize: '14px',
            fontWeight: 500,
            backgroundColor: feedback.type === 'error' ? '#FEF2F2' : '#ECFDF5',
            color: feedback.type === 'error' ? '#B91C1C' : '#047857',
            border: `1px solid ${feedback.type === 'error' ? '#FECACA' : '#A7F3D0'}`,
          }}
        >
          {feedback.message}
        </div>
      )}

      {/* 2. Wireframe Subject Header Card */}
      <SubjectHeaderCard
        subject={subjectData}
        onEditSubject={handleEditSubject}
        onSubjectSettings={handleSubjectSettings}
      />

      {/* 3. Wireframe Chapter List Section */}
      <section className="sc-chapters-section">
        <div className="sc-section-header">
          <div className="sc-section-title-wrap">
            <IconFolder width={14.67} height={10.67} color="#6C757D" />
            <span className="sc-section-heading">DANH SÁCH CHƯƠNG</span>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <button
              type="button"
              onClick={() =>
                navigate(`${portalPrefix}/exams/${subjectData.subjectId}/list`, {
                  state: { subjectTitle: subjectData.title },
                })
              }
              style={{
                padding: '4px 10px',
                fontSize: '12.5px',
                fontWeight: 600,
                color: '#0051D5',
                background: '#EFF4FF',
                border: '1px solid #D3E4FE',
                borderRadius: '6px',
                cursor: 'pointer',
              }}
            >
              Xem tất cả đề ({subjectData.totalExams})
            </button>
            <span className="sc-section-count">{chapters.length} chương</span>
          </div>
        </div>

        {isLoading ? (
          <div style={{ padding: '24px', textAlign: 'center', color: '#64748B' }}>
            Đang tải danh sách chương...
          </div>
        ) : (
          <div className="sc-chapter-cards-list">
            {chapters.map((chap) => (
              <ChapterCard
                key={chap.id}
                chapter={{ ...chap, questionCount: chap.examCount ?? 0 }}
                unitLabel="đề thi"
                onOpenChapter={handleOpenChapter}
                onEditChapter={handleEditChapter}
                onDeleteChapter={handleDeleteChapter}
              />
            ))}
          </div>
        )}

        {/* 4. Wireframe Dotted Bottom Button */}
        <AddChapterDottedButton onAddChapter={handleAddChapter} />
      </section>

      {/* 5. Popup chung cho các tác vụ thêm / sửa 1 trường dữ liệu */}
      <SingleInputModal
        isOpen={modalConfig.isOpen}
        title={modalConfig.title}
        subtitle={modalConfig.subtitle}
        label={modalConfig.label}
        placeholder={modalConfig.placeholder}
        defaultValue={modalConfig.defaultValue}
        confirmText={modalConfig.confirmText}
        cancelText={modalConfig.cancelText}
        iconType={modalConfig.iconType}
        onConfirm={handleModalConfirm}
        onClose={handleModalClose}
      />
    </div>
  );
}
