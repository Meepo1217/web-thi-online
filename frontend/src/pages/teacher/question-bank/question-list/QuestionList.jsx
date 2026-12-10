import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useParams, useNavigate, useLocation } from 'react-router-dom';
import QuestionListHeader from './QuestionListHeader';
import QuestionListFilterBar from './QuestionListFilterBar';
import QuestionBatchToolbar from './QuestionBatchToolbar';
import QuestionCard from './QuestionCard';
import QuestionPagination from './QuestionPagination';
import QuestionDeleteModal from '../question-delete/QuestionDeleteModal';
import ImportExamFileModal from '../../exam-management/exam-edit/ImportExamFileModal';
import {
  SUBJECT_INFO,
  FILTER_OPTIONS,
} from './questionListData';
import { questionService } from '../../../../services/questionService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './question-list.css';

const DIFFICULTY_TO_CARD = {
  easy: { bloom: 'Nhận biết', bloomType: 'nhan-biet' },
  medium: { bloom: 'Thông hiểu', bloomType: 'thong-hieu' },
  hard: { bloom: 'Vận dụng cao', bloomType: 'vd-cao' },
};

const OPTION_KEYS = ['A', 'B', 'C', 'D'];

function mapApiQuestionToCard(q) {
  const diff = DIFFICULTY_TO_CARD[q.difficulty] || DIFFICULTY_TO_CARD.medium;
  const answers = Array.isArray(q.answers)
    ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
    : [];

  return {
    id: q.id,
    code: `Q-${String(q.id).padStart(4, '0')}`,
    type: 'mcq',
    difficulty: q.difficulty,
    bloom: diff.bloom,
    bloomType: diff.bloomType,
    chapter: q.chapter?.name || 'Chưa phân chương',
    subjectId: q.subject_id,
    chapterId: q.chapter_id,
    content: q.content,
    explanation: q.explanation || '',
    usageCount: q.exam_questions_count ?? 0,
    tags: [q.subject?.code, diff.bloom].filter(Boolean),
    options: answers.map((ans, idx) => ({
      id: ans.id,
      key: OPTION_KEYS[idx] || String(idx + 1),
      text: ans.content,
      isCorrect: Boolean(ans.is_correct),
    })),
  };
}

/**
 * QuestionList - Màn hình Danh sách câu hỏi theo môn học
 * Thiết kế pixel-perfect theo Figma:
 * - Breadcrumbs & Sync cloud status
 * - Main header banner & 4 quick actions
 * - Smart search & 4 filters & Active chips
 * - Batch action toolbar khi chọn câu hỏi
 * - 5 Question cards với nhiều format (MCQ, True/False, Short Answer)
 * - Academic pagination footer
 * - Chi tiết câu hỏi modal & Xóa câu hỏi confirmation modal
 */
export default function QuestionList() {
  const { subjectId, chapterId: chapterIdParam } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const chapterId = chapterIdParam || location.state?.chapterId || null;

  const [subjectInfo, setSubjectInfo] = useState({
    ...SUBJECT_INFO,
    name: location.state?.subjectTitle || SUBJECT_INFO.name,
  });
  const [questions, setQuestions] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [selectedIds, setSelectedIds] = useState([]);

  const [searchTerm, setSearchTerm] = useState('');
  const [filters, setFilters] = useState({
    bloom: 'all',
  });
  const [activeChips, setActiveChips] = useState([]);

  const [deleteModalState, setDeleteModalState] = useState({
    isOpen: false,
    target: null,
    count: 1,
  });

  const [isImportModalOpen, setIsImportModalOpen] = useState(false);
  const [alertInfo, setAlertInfo] = useState(null);

  const [currentPage, setCurrentPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);

  const fetchQuestions = useCallback(async () => {
    setIsLoading(true);
    try {
      const params = { per_page: 100 };
      if (subjectId && /^\d+$/.test(String(subjectId))) {
        params.subject_id = Number(subjectId);
      }
      if (chapterId && /^\d+$/.test(String(chapterId))) {
        params.chapter_id = Number(chapterId);
      }
      const res = await questionService.getQuestions(params);
      const rows = Array.isArray(res?.data) ? res.data : [];
      setQuestions(rows.map(mapApiQuestionToCard));

      if (subjectId && /^\d+$/.test(String(subjectId))) {
        subjectService
          .getSubjectDetail(subjectId)
          .then((subRes) => {
            if (subRes?.data) {
              setSubjectInfo((prev) => ({
                ...prev,
                name: subRes.data.name,
                code: subRes.data.code,
                description: subRes.data.description || prev.description,
                totalQuestions: subRes.data.questions_count ?? rows.length,
              }));
            }
          })
          .catch(() => {});
      }
    } catch (error) {
      setAlertInfo({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tải danh sách câu hỏi.'),
      });
    } finally {
      setIsLoading(false);
    }
  }, [subjectId, chapterId]);

  useEffect(() => {
    fetchQuestions();
  }, [fetchQuestions]);

  // Toggle chọn 1 câu hỏi
  const handleToggleSelect = (questionId) => {
    setSelectedIds((prev) =>
      prev.includes(questionId)
        ? prev.filter((id) => id !== questionId)
        : [...prev, questionId]
    );
  };

  // Toggle chọn tất cả câu hỏi đang hiển thị
  const handleToggleSelectAll = () => {
    if (selectedIds.length === questions.length) {
      setSelectedIds([]);
    } else {
      setSelectedIds(questions.map((q) => q.id));
    }
  };

  // Thay đổi bộ lọc select
  const handleFilterChange = (key, value) => {
    setFilters((prev) => ({ ...prev, [key]: value }));
    if (key === 'bloom') {
      if (value === 'all') {
        setActiveChips((prev) => prev.filter((c) => c.id !== 'bloom'));
      } else {
        const found = FILTER_OPTIONS.bloomLevels.find((b) => b.value === value);
        const label = found ? found.label.toUpperCase() : value.toUpperCase();
        setActiveChips((prev) => {
          const others = prev.filter((c) => c.id !== 'bloom');
          return [...others, { id: 'bloom', label, color: 'slate' }];
        });
      }
    }
  };

  // Xóa chip lọc
  const handleRemoveChip = (chipId) => {
    setActiveChips((prev) => prev.filter((c) => c.id !== chipId));
    if (chipId === 'bloom') {
      setFilters((prev) => ({ ...prev, bloom: 'all' }));
    }
  };

  // Xóa tất cả bộ lọc
  const handleClearAllFilters = () => {
    setActiveChips([]);
    setSearchTerm('');
    setFilters({
      bloom: 'all',
    });
  };

  // Mở modal xóa đơn lẻ
  const handleRequestDelete = (question) => {
    setDeleteModalState({
      isOpen: true,
      target: question,
      count: 1,
    });
  };

  // Mở modal xóa hàng loạt đã chọn
  const handleRequestBatchDelete = () => {
    if (selectedIds.length === 0) return;
    setDeleteModalState({
      isOpen: true,
      target: null,
      count: selectedIds.length,
    });
  };

  // Xác nhận xóa trên API thật
  const handleConfirmDelete = async () => {
    try {
      if (deleteModalState.target) {
        const targetId = deleteModalState.target.id;
        await questionService.deleteQuestion(targetId);
        setQuestions((prev) => prev.filter((q) => q.id !== targetId));
        setSelectedIds((prev) => prev.filter((id) => id !== targetId));
        showAlert('success', 'Đã xóa câu hỏi thành công.');
      } else {
        const res = await questionService.batchDeleteQuestions(selectedIds);
        setQuestions((prev) => prev.filter((q) => !selectedIds.includes(q.id)));
        setSelectedIds([]);
        showAlert('success', res?.message || 'Đã xóa hàng loạt câu hỏi thành công.');
      }
    } catch (error) {
      showAlert('error', getApiErrorMessage(error, 'Không thể xóa câu hỏi.'));
    } finally {
      setDeleteModalState({ isOpen: false, target: null, count: 1 });
    }
  };

  // Action handlers
  const handleAddQuestion = () => {
    navigate(subjectId ? `/teacher/questions/${subjectId}/create` : '/teacher/questions/create', {
      state: { chapterId },
    });
  };

  const handleAutoShuffle = () => {
    navigate(subjectId ? `/teacher/questions/${subjectId}` : '/teacher/questions');
  };

  const handleExport = () => {
    alert('Đang kết xuất dữ liệu toàn bộ ngân hàng câu hỏi môn Toán học THPT...');
  };

  const handleDownloadTemplate = () => {
    setIsImportModalOpen(true);
  };

  const showAlert = (type, message) => {
    setAlertInfo({ type, message });
    setTimeout(() => {
      setAlertInfo(null);
    }, 3500);
  };

  const handleImportSuccess = (importedQuestions, mode, fileName) => {
    if (mode === 'replace') {
      setQuestions(importedQuestions);
      setSelectedIds([]);
      showAlert(
        'success',
        `Đã thay thế toàn bộ ngân hàng câu hỏi bằng ${importedQuestions.length} câu hỏi từ tệp "${fileName}"!`
      );
    } else {
      setQuestions((prev) => [...importedQuestions, ...prev]);
      showAlert(
        'success',
        `Đã nạp thành công ${importedQuestions.length} câu hỏi từ tệp "${fileName}" vào ngân hàng câu hỏi!`
      );
    }
  };

  const handleViewDetail = (question) => {
    navigate(`/teacher/questions/detail/${question.id}`);
  };

  const handleEditQuestion = (question) => {
    navigate(`/teacher/questions/edit/${question.id}`);
  };

  // Lọc câu hỏi theo từ khóa tìm kiếm và mức độ nhận thức
  const filteredQuestions = useMemo(() => {
    return questions.filter((q) => {
      if (searchTerm) {
        const lower = searchTerm.toLowerCase();
        const matchSearch =
          q.code.toLowerCase().includes(lower) ||
          q.content.toLowerCase().includes(lower) ||
          q.chapter.toLowerCase().includes(lower) ||
          q.tags?.some((t) => t.toLowerCase().includes(lower));
        if (!matchSearch) return false;
      }

      if (filters.bloom && filters.bloom !== 'all') {
        const matchBloom =
          q.bloomType === filters.bloom ||
          (filters.bloom === 'van-dung-cao' && q.bloomType === 'vd-cao');
        if (!matchBloom) return false;
      }

      return true;
    });
  }, [questions, searchTerm, filters.bloom]);

  return (
    <div className="ql-page-container">
      {/* 1. Thanh tiêu đề & Điều hướng & 4 Nút hành động */}
      <QuestionListHeader
        subject={subjectInfo}
        onAddQuestion={handleAddQuestion}
        onAutoShuffle={handleAutoShuffle}
        onExport={handleExport}
        onImportFile={() => setIsImportModalOpen(true)}
        onDownloadTemplate={handleDownloadTemplate}
      />

      {/* Thông báo Alert Toast */}
      {alertInfo && (
        <div
          style={{
            maxWidth: '1280px',
            margin: '0 auto 16px',
            padding: '10px 24px',
            borderRadius: '6px',
            fontSize: '14px',
            background: alertInfo.type === 'error' ? '#FEE2E2' : '#DCFCE7',
            color: alertInfo.type === 'error' ? '#991B1B' : '#166534',
            border: `1px solid ${alertInfo.type === 'error' ? '#FCA5A5' : '#86EFAC'}`,
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            zIndex: 10,
          }}
        >
          <span>{alertInfo.type === 'error' ? '⚠️' : '✅'}</span>
          <span>{alertInfo.message}</span>
        </div>
      )}

      {/* 2. Thanh tìm kiếm thông minh & 4 bộ lọc & Active Chips */}
      <QuestionListFilterBar
        searchTerm={searchTerm}
        onSearchChange={setSearchTerm}
        filters={filters}
        onFilterChange={handleFilterChange}
        activeChips={activeChips}
        onRemoveChip={handleRemoveChip}
        onClearAllFilters={handleClearAllFilters}
      />

      {/* 3. Thanh thao tác hàng loạt (Hiển thị khi có câu hỏi được chọn) */}
      <QuestionBatchToolbar
        selectedCount={selectedIds.length}
        isAllSelected={
          questions.length > 0 && selectedIds.length === questions.length
        }
        onToggleSelectAll={handleToggleSelectAll}
        onMoveFolder={() =>
          alert(`Chuyển ${selectedIds.length} câu hỏi sang chuyên đề khác`)
        }
        onChangeBloom={() =>
          alert(`Thay đổi mức độ Bloom cho ${selectedIds.length} câu hỏi`)
        }
        onExportSelected={() =>
          alert(`Kết xuất ${selectedIds.length} câu hỏi đã chọn`)
        }
        onDeleteSelected={handleRequestBatchDelete}
      />

      {/* 4. Canvas danh sách câu hỏi */}
      <div className="ql-canvas">
        {filteredQuestions.length > 0 ? (
          filteredQuestions.map((question) => (
            <QuestionCard
              key={question.id}
              question={question}
              isSelected={selectedIds.includes(question.id)}
              onToggleSelect={handleToggleSelect}
              onViewDetail={handleViewDetail}
              onEdit={handleEditQuestion}
              onDelete={handleRequestDelete}
            />
          ))
        ) : (
          <div className="ql-empty-state">
            <div className="ql-empty-icon">🔍</div>
            <h3 className="ql-empty-title">Không tìm thấy câu hỏi phù hợp</h3>
            <p className="ql-empty-desc">
              Vui lòng thử điều chỉnh lại từ khóa tìm kiếm hoặc xóa các bộ lọc đang
              áp dụng.
            </p>
          </div>
        )}
      </div>

      {/* 5. Phân trang học thuật */}
      <QuestionPagination
        currentPage={currentPage}
        pageSize={pageSize}
        totalItems={1420}
        totalPages={142}
        onPageChange={setCurrentPage}
        onPageSizeChange={setPageSize}
      />

      {/* 6. Popup xác nhận xóa câu hỏi chuẩn Figma */}
      <QuestionDeleteModal
        isOpen={deleteModalState.isOpen}
        question={
          deleteModalState.target || {
            code: selectedIds[0] || 'MATH-12-0482',
            linkedExamsCount: selectedIds.length > 1 ? selectedIds.length * 2 : 3,
            studentSubmissionsCount: '1,420',
          }
        }
        onConfirm={handleConfirmDelete}
        onCancel={() =>
          setDeleteModalState({ isOpen: false, target: null, count: 1 })
        }
      />

      {/* 7. Popup đẩy file câu hỏi lên ngân hàng */}
      <ImportExamFileModal
        isOpen={isImportModalOpen}
        onClose={() => setIsImportModalOpen(false)}
        onImportSuccess={handleImportSuccess}
        currentCount={questions.length}
        title="Đẩy file câu hỏi lên Ngân hàng câu hỏi"
        subtitle="Hỗ trợ file Word (.docx), Excel (.xlsx), PDF hoặc Text"
        badgeText="Nhập câu hỏi ngân hàng"
        targetName="ngân hàng câu hỏi"
      />
    </div>
  );
}
