import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useParams, useLocation, useNavigate, Link } from 'react-router-dom';
import ExamCard from './ExamCard';
import QuestionPagination from '../../question-bank/question-list/QuestionPagination';
import QuestionDeleteModal from '../../question-bank/question-delete/QuestionDeleteModal';
import ExportExamModal from '../exam-edit/ExportExamModal';
import SingleInputModal from '../../../../components/ui/SingleInputModal';
import {
  IconArrowRight,
  IconChevronRight,
  IconFolder,
  IconExport,
  IconSearch,
  IconChevronDown,
  IconClose,
  IconPlus,
  IconTrash,
} from '../../../../components/ui/icons';
import {
  EXAM_SUBJECT_INFO,
  EXAM_FILTER_OPTIONS,
} from './examListData';
import { examService } from '../../../../services/examService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import '../../question-bank/question-list/question-list.css';
import '../../question-bank/question-delete/question-delete.css';

const STATUS_BADGE = {
  published: { level: 'SẴN SÀNG', levelType: 'van-dung' },
  archived: { level: 'LƯU TRỮ', levelType: 'nhan-biet' },
};

function mapExamToCard(exam) {
  const badge = STATUS_BADGE[exam.status] || STATUS_BADGE.published;
  return {
    id: exam.id,
    code: exam.code || `#EX-${exam.id}`,
    title: exam.title,
    description: exam.description || 'Đề thi trắc nghiệm 4 đáp án.',
    duration: `${exam.duration} phút`,
    durationMinutes: exam.duration,
    questionCount: exam.total_questions ?? exam.exam_questions_count ?? 0,
    status: exam.status || 'published',
    level: badge.level,
    levelType: badge.levelType,
    tags: [
      exam.subject?.code,
      exam.chapter?.name,
      exam.status === 'archived' ? 'Lưu trữ' : 'Sẵn sàng',
    ].filter(Boolean),
    author: exam.creator?.name || 'Giảng viên',
    date: exam.created_at ? new Date(exam.created_at).toLocaleDateString('vi-VN') : '',
    usageCount: exam.sessions_count ?? 0,
  };
}

/**
 * ExamList - Màn hình Danh sách đề thi (Level 3)
 * Kế thừa trực tiếp cấu trúc của QuestionList trong Question Bank
 * Route: /teacher/exams/:subjectId/list
 */
export default function ExamList() {
  const { subjectId, chapterId: chapterIdParam } = useParams();
  const location = useLocation();
  const navigate = useNavigate();
  const portalPrefix = usePortalPrefix();
  const chapterId = chapterIdParam || location.state?.chapterId || null;

  const [subjectTitle, setSubjectTitle] = useState(
    location.state?.subjectTitle || ''
  );
  const [chapterTitle, setChapterTitle] = useState(
    location.state?.chapterTitle || ''
  );

  const [exams, setExams] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [feedback, setFeedback] = useState(null);
  const [selectedIds, setSelectedIds] = useState([]);
  const [searchTerm, setSearchTerm] = useState('');
  const [filterLevel, setFilterLevel] = useState('all');
  const [activeChips, setActiveChips] = useState([]);

  const [currentPage, setCurrentPage] = useState(1);
  const pageSize = 10;

  const [deleteModalState, setDeleteModalState] = useState({
    isOpen: false,
    exam: null,
    count: 1,
  });

  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
  const [exportTargetExam, setExportTargetExam] = useState(null);

  const fetchExams = useCallback(async () => {
    setIsLoading(true);
    setFeedback(null);
    try {
      const params = { per_page: 100 };
      if (subjectId && /^\d+$/.test(String(subjectId))) {
        params.subject_id = Number(subjectId);
      }
      if (chapterId && /^\d+$/.test(String(chapterId))) {
        params.chapter_id = Number(chapterId);
      }
      const res = await examService.getExams(params);
      const rows = Array.isArray(res?.data) ? res.data : [];
      setExams(rows.map(mapExamToCard));

      if (subjectId && /^\d+$/.test(String(subjectId))) {
        subjectService
          .getSubjectDetail(subjectId)
          .then((subRes) => {
            if (subRes?.data?.name) {
              setSubjectTitle(subRes.data.name);
            }
            if (chapterId && Array.isArray(subRes?.data?.chapters)) {
              const matchedChapter = subRes.data.chapters.find(
                (ch) => String(ch.id) === String(chapterId)
              );
              if (matchedChapter?.name) {
                setChapterTitle(matchedChapter.name);
              }
            }
          })
          .catch(() => {});
      }
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tải danh sách đề thi.'),
      });
    } finally {
      setIsLoading(false);
    }
  }, [subjectId, chapterId]);

  useEffect(() => {
    fetchExams();
  }, [fetchExams]);

  // Toggle chọn một đề thi
  const handleToggleSelect = (examId) => {
    setSelectedIds((prev) =>
      prev.includes(examId)
        ? prev.filter((id) => id !== examId)
        : [...prev, examId]
    );
  };

  // Toggle chọn tất cả
  const handleToggleSelectAll = () => {
    if (selectedIds.length === exams.length) {
      setSelectedIds([]);
    } else {
      setSelectedIds(exams.map((e) => e.id));
    }
  };

  // Lọc theo level
  const handleLevelChange = (level) => {
    setFilterLevel(level);
    if (level === 'all') {
      setActiveChips((prev) => prev.filter((c) => c.id !== 'level'));
    } else {
      const found = EXAM_FILTER_OPTIONS.levels.find((l) => l.value === level);
      const label = found ? found.label.toUpperCase() : level.toUpperCase();
      setActiveChips((prev) => {
        const others = prev.filter((c) => c.id !== 'level');
        return [...others, { id: 'level', label, color: 'slate' }];
      });
    }
  };

  // Xóa chip lọc
  const handleRemoveChip = (chipId) => {
    setActiveChips((prev) => prev.filter((c) => c.id !== chipId));
    if (chipId === 'level') setFilterLevel('all');
  };

  // Mở modal xóa đề thi đơn lẻ
  const handleRequestDelete = (exam) => {
    setDeleteModalState({
      isOpen: true,
      exam,
      count: 1,
    });
  };

  // Mở modal xóa hàng loạt đã chọn
  const handleRequestBatchDelete = () => {
    if (selectedIds.length === 0) return;
    setDeleteModalState({
      isOpen: true,
      exam: {
        code: `${selectedIds.length} ĐỀ THI ĐÃ CHỌN`,
        linkedExamsCount: selectedIds.length,
        studentSubmissionsCount: '0',
      },
      count: selectedIds.length,
    });
  };

  // Xác nhận xóa trên API thật
  const handleConfirmDelete = async () => {
    setFeedback(null);
    try {
      if (deleteModalState.count > 1) {
        await Promise.all(selectedIds.map((id) => examService.deleteExam(id)));
        setExams((prev) => prev.filter((e) => !selectedIds.includes(e.id)));
        setSelectedIds([]);
        setFeedback({ type: 'success', message: 'Đã xóa các đề thi đã chọn.' });
      } else if (deleteModalState.exam?.id) {
        await examService.deleteExam(deleteModalState.exam.id);
        setExams((prev) => prev.filter((e) => e.id !== deleteModalState.exam.id));
        setSelectedIds((prev) => prev.filter((id) => id !== deleteModalState.exam.id));
        setFeedback({ type: 'success', message: 'Đã xóa đề thi thành công.' });
      }
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể xóa đề thi.'),
      });
    } finally {
      setDeleteModalState({ isOpen: false, exam: null, count: 1 });
    }
  };

  // Thêm đề thi mới nhanh trên API thật
  const handleCreateExam = async (examTitle) => {
    setFeedback(null);
    try {
      let targetSubjectId = subjectId && /^\d+$/.test(String(subjectId)) ? Number(subjectId) : null;
      if (!targetSubjectId) {
        const subRes = await subjectService.getSubjects({ per_page: 1 });
        targetSubjectId = subRes?.data?.[0]?.id || null;
      }
      if (!targetSubjectId) {
        setFeedback({ type: 'error', message: 'Vui lòng tạo ít nhất 1 môn học trước khi tạo đề thi.' });
        return;
      }

      const res = await examService.createExam({
        subject_id: targetSubjectId,
        chapter_id: chapterId && /^\d+$/.test(String(chapterId)) ? Number(chapterId) : null,
        title: examTitle.trim(),
        duration: 45,
        pass_score: 5.0,
      });
      const created = mapExamToCard(res.data);
      setExams((prev) => [created, ...prev]);
      setIsCreateModalOpen(false);
      setFeedback({ type: 'success', message: `Đã tạo đề thi "${created.title}" thành công.` });
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tạo đề thi mới.'),
      });
    }
  };

  // Lọc đề thi
  const filteredExams = useMemo(() => {
    return exams.filter((exam) => {
      const matchSearch =
        !searchTerm ||
        exam.title.toLowerCase().includes(searchTerm.toLowerCase()) ||
        exam.code.toLowerCase().includes(searchTerm.toLowerCase()) ||
        exam.tags?.some((t) => t.toLowerCase().includes(searchTerm.toLowerCase()));

      const matchLevel =
        filterLevel === 'all' || exam.levelType === filterLevel;

      return matchSearch && matchLevel;
    });
  }, [exams, searchTerm, filterLevel]);

  const paginatedExams = useMemo(() => {
    const start = (currentPage - 1) * pageSize;
    return filteredExams.slice(start, start + pageSize);
  }, [filteredExams, currentPage, pageSize]);

  useEffect(() => {
    setCurrentPage(1);
  }, [searchTerm, filterLevel]);

  const hasSubject = Boolean(subjectId && subjectTitle && subjectTitle !== 'Quản lý đề thi');
  const headingTitle = hasSubject
    ? chapterTitle
      ? `${subjectTitle} • ${chapterTitle}`
      : subjectTitle
    : 'Tất cả đề thi';

  return (
    <div className="ql-page-container">
      {/* 1. Thanh tiêu đề & Điều hướng (Kế thừa 100% QuestionListHeader) */}
      <div className="ql-header-section">
        {/* Breadcrumb and Context Navigation */}
        <div className="ql-breadcrumb-bar">
          <nav className="ql-breadcrumb-nav" aria-label="Breadcrumb">
            <Link to={`${portalPrefix}/exams`} className="ql-breadcrumb-link">
              Quản lý đề thi
            </Link>
            {hasSubject && (
              <>
                <span className="ql-breadcrumb-sep">
                  <IconChevronRight width={5} height={8} color="#76777D" />
                </span>
                <Link
                  to={`${portalPrefix}/exams/${subjectId}`}
                  state={{ subjectTitle }}
                  className="ql-breadcrumb-link"
                >
                  {subjectTitle}
                </Link>
              </>
            )}
            <span className="ql-breadcrumb-sep">
              <IconChevronRight width={5} height={8} color="#76777D" />
            </span>
            <span className="ql-breadcrumb-current">
              {chapterTitle || 'Danh sách đề thi'}
            </span>
          </nav>

          {/* Sync Status Badge */}
          <div className="ql-sync-badge">
            <span className="ql-sync-dot" />
            <span className="ql-sync-text">{EXAM_SUBJECT_INFO.syncStatus}</span>
          </div>
        </div>

        {/* Main Header Banner & Quick Actions */}
        <div className="ql-main-banner">
          <div className="ql-banner-left">
            <div className="ql-title-row">
              <div className="ql-subject-icon-box">
                <IconFolder width={21} height={21} color="#0051D5" />
              </div>
              <h1 className="ql-page-title">
                Danh sách đề thi: {headingTitle}
              </h1>
              <span className="ql-count-badge">
                {exams.length} ĐỀ THI
              </span>
            </div>
            <p className="ql-page-desc">{EXAM_SUBJECT_INFO.description}</p>
          </div>

          {/* Action Buttons Cluster */}
          <div className="ql-action-cluster">
            <button
              type="button"
              className="ql-btn ql-btn-soft"
              onClick={() => {
                const target =
                  selectedIds.length > 0
                    ? exams.find((e) => e.id === selectedIds[0])
                    : exams[0];
                if (!target) {
                  setFeedback({ type: 'error', message: 'Chưa có đề thi nào để xuất file.' });
                  return;
                }
                setExportTargetExam(target);
              }}
            >
              <IconExport width={12} height={12} color="#76777D" />
              <span>Xuất đề Word / Excel</span>
            </button>

            <button
              type="button"
              className="ql-btn ql-btn-danger-outline"
              onClick={selectedIds.length > 0 ? handleRequestBatchDelete : () => handleRequestDelete(exams[0])}
              title="Xóa đề thi"
            >
              <IconTrash width={13} height={14} color="#BA1A1A" />
              <span>{selectedIds.length > 0 ? `Xóa (${selectedIds.length})` : 'Xóa đề thi'}</span>
            </button>

            <button
              type="button"
              className="ql-btn ql-btn-dark"
              onClick={() => setIsCreateModalOpen(true)}
              title="Khởi tạo đề thi mới"
            >
              <IconPlus width={10.5} height={10.5} color="#FFFFFF" />
              <span>Tạo đề thi mới</span>
            </button>
          </div>
        </div>
      </div>

      {/* 2. Filter Bar: Tìm kiếm + Lọc mức độ */}
      <div className="ql-filter-container">
        <div className="ql-filter-top-row">
          <div className="ql-search-wrapper">
            <span className="ql-search-icon">
              <IconSearch width={15} height={15} color="#76777D" />
            </span>
            <input
              type="text"
              className="ql-search-input"
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              placeholder="Tìm kiếm theo mã đề (#EXAM-12-001), tên đề, chuyên đề..."
            />
          </div>

          <div className="ql-select-wrapper">
            <select
              className={`ql-select ${filterLevel !== 'all' ? 'ql-select--active' : ''}`}
              value={filterLevel}
              onChange={(e) => handleLevelChange(e.target.value)}
            >
              {EXAM_FILTER_OPTIONS.levels.map((opt) => (
                <option key={opt.value} value={opt.value}>
                  {opt.label}
                </option>
              ))}
            </select>
            <span className="ql-select-arrow">
              <IconChevronDown width={9} height={6} color="#76777D" />
            </span>
          </div>
        </div>

        {/* Active Chips Row */}
        {activeChips.length > 0 && (
          <div className="ql-chips-row">
            <span className="ql-chips-label">ĐANG LỌC:</span>
            {activeChips.map((chip) => (
              <div
                key={chip.id}
                className={`ql-chip ${chip.color === 'blue' ? 'ql-chip-blue' : 'ql-chip-slate'}`}
              >
                <span className="ql-chip-text">{chip.label}</span>
                <button
                  type="button"
                  className="ql-chip-remove"
                  onClick={() => handleRemoveChip(chip.id)}
                >
                  <IconClose width={8} height={8} color="currentColor" />
                </button>
              </div>
            ))}

            <button
              type="button"
              className="ql-clear-all-btn"
              onClick={() => {
                setActiveChips([]);
                setSearchTerm('');
                setFilterLevel('all');
              }}
            >
              Xóa tất cả bộ lọc
            </button>
          </div>
        )}
      </div>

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

      {/* 3. Canvas Danh sách đề thi */}
      <div className="ql-canvas">
        {isLoading ? (
          <div className="ql-empty-state">
            <h3 className="ql-empty-title">Đang tải danh sách đề thi...</h3>
          </div>
        ) : paginatedExams.length > 0 ? (
          paginatedExams.map((exam) => (
            <ExamCard
              key={exam.id}
              exam={exam}
              isSelected={selectedIds.includes(exam.id)}
              onToggleSelect={handleToggleSelect}
              onViewDetail={(item) =>
                navigate(
                  subjectId ? `${portalPrefix}/exams/${subjectId}/detail/${item.id}` : `${portalPrefix}/exams/detail/${item.id}`,
                  { state: { exam: item } }
                )
              }
              onEdit={(item) =>
                navigate(
                  subjectId ? `${portalPrefix}/exams/${subjectId}/edit/${item.id}` : `${portalPrefix}/exams/edit/${item.id}`,
                  { state: { exam: item } }
                )
              }
              onDelete={handleRequestDelete}
            />
          ))
        ) : (
          <div className="ql-empty-state">
            <div className="ql-empty-icon">🔍</div>
            <h3 className="ql-empty-title">Không tìm thấy đề thi phù hợp</h3>
            <p className="ql-empty-desc">
              Vui lòng thử điều chỉnh từ khóa tìm kiếm hoặc mức độ lọc đề.
            </p>
          </div>
        )}
      </div>

      {/* 4. Phân trang */}
      {filteredExams.length > 0 && (
        <QuestionPagination
          currentPage={currentPage}
          totalPages={Math.ceil(filteredExams.length / pageSize) || 1}
          pageSize={pageSize}
          totalItems={filteredExams.length}
          onPageChange={setCurrentPage}
          onPageSizeChange={() => {}}
        />
      )}

      {/* 5. Modal Tạo đề thi mới */}
      <SingleInputModal
        isOpen={isCreateModalOpen}
        title="Tạo đề thi mới"
        subtitle={`Khởi tạo đề thi mới thuộc chuyên mục: ${chapterTitle}`}
        label="TÊN ĐỀ THI"
        placeholder="Ví dụ: Đề kiểm tra 1 tiết Đại số hoặc Đề thi thử số 01"
        confirmText="Tạo đề thi"
        cancelText="Hủy bỏ"
        iconType="plus"
        onConfirm={handleCreateExam}
        onClose={() => setIsCreateModalOpen(false)}
      />

      {/* 6. Modal Xác nhận xóa đề thi */}
      <QuestionDeleteModal
        isOpen={deleteModalState.isOpen}
        question={deleteModalState.exam || { code: 'EXAM-01' }}
        onConfirm={handleConfirmDelete}
        onCancel={() => setDeleteModalState({ isOpen: false, exam: null, count: 1 })}
      />

      {/* 7. Modal Xuất đề thi ra Word / Excel (nhiều mã đề) */}
      <ExportExamModal
        isOpen={Boolean(exportTargetExam)}
        onClose={() => setExportTargetExam(null)}
        exam={exportTargetExam}
        onExportSuccess={(filename) =>
          setFeedback({ type: 'success', message: `Đã xuất đề thi thành công: ${filename}` })
        }
      />
    </div>
  );
}
