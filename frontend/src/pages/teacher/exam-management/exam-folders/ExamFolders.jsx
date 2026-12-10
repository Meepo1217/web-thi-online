import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  IconArrowRight,
  IconPlus,
} from '../../../../components/ui/icons';
import QuestionBankKpiCards from '../../question-bank/subject-folders/QuestionBankKpiCards';
import QuestionBankFilterBar from '../../question-bank/subject-folders/QuestionBankFilterBar';
import SubjectFolderCard from '../../question-bank/subject-folders/SubjectFolderCard';
import RecentFoldersWidget from '../../question-bank/subject-folders/RecentFoldersWidget';
import ContributionChartWidget from '../../question-bank/subject-folders/ContributionChartWidget';
import CreateFolderModal from '../../question-bank/subject-folders/CreateFolderModal';
import DeleteFolderModal from '../../question-bank/subject-folders/DeleteFolderModal';
import {
  EXAM_METRICS,
  RECENT_EXAMS_FOLDERS,
  EXAM_CONTRIBUTION_ANALYTICS,
} from './examFoldersData';
import {
  subjectService,
  mapSubjectToFolderCard,
} from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import '../../question-bank/subject-folders/question-bank.css';

/**
 * ExamFolders - Màn hình Thư mục môn học của Quản lý đề thi (Level 1)
 * Route: /teacher/exams
 */
export default function ExamFolders() {
  const navigate = useNavigate();
  const [folders, setFolders] = useState([]);
  const [metrics, setMetrics] = useState(EXAM_METRICS);
  const [searchTerm, setSearchTerm] = useState('');
  const [sortOrder, setSortOrder] = useState('newest');
  const [viewMode, setViewMode] = useState('grid');
  const [isLoading, setIsLoading] = useState(true);
  const [feedback, setFeedback] = useState(null);

  // Modals state
  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
  const [deleteModalState, setDeleteModalState] = useState({
    isOpen: false,
    folder: null,
  });

  const syncMetrics = useCallback((mappedFolders) => {
    const totalExams = mappedFolders.reduce((sum, item) => sum + (item.examsCount || 0), 0);
    setMetrics((prev) => ({
      ...prev,
      totalFolders: {
        ...prev.totalFolders,
        value: String(mappedFolders.length),
        subtext: `${mappedFolders.length} môn trên hệ thống`,
      },
      totalQuestions: {
        ...prev.totalQuestions,
        value: totalExams.toLocaleString('vi-VN'),
        subtext: 'Đồng bộ từ Supabase',
      },
    }));
  }, []);

  const fetchSubjects = useCallback(async () => {
    setIsLoading(true);
    setFeedback(null);
    try {
      const response = await subjectService.getSubjects();
      const rows = Array.isArray(response?.data) ? response.data : [];
      const mapped = rows.map((item, idx) => mapSubjectToFolderCard(item, idx, 'exam'));
      setFolders(mapped);
      syncMetrics(mapped);
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tải danh sách môn học. Vui lòng đăng nhập lại.'),
      });
    } finally {
      setIsLoading(false);
    }
  }, [syncMetrics]);

  useEffect(() => {
    fetchSubjects();
  }, [fetchSubjects]);

  // Chuyển sang Level 2: Danh sách chương của môn học
  const handleOpenFolder = (folderId) => {
    navigate(`/teacher/exams/${folderId}`);
  };

  // Mở modal xóa thư mục
  const handleOpenDeleteModal = (targetFolder) => {
    setDeleteModalState({
      isOpen: true,
      folder: targetFolder || folders[0] || null,
    });
  };

  // Xác nhận xóa thư mục trên API
  const handleConfirmDelete = async (folderToDelete) => {
    if (!folderToDelete?.id) return;
    setFeedback(null);
    try {
      await subjectService.deleteSubject(folderToDelete.id);
      const nextFolders = folders.filter((f) => f.id !== folderToDelete.id);
      setFolders(nextFolders);
      syncMetrics(nextFolders);
      setDeleteModalState({ isOpen: false, folder: null });
      setFeedback({
        type: 'success',
        message: `Đã xóa môn học "${folderToDelete.title}" thành công.`,
      });
    } catch (error) {
      setDeleteModalState({ isOpen: false, folder: null });
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể xóa môn học.'),
      });
    }
  };

  // Tạo môn học mới trên API
  const handleSubmitCreateFolder = async (newFolder) => {
    setFeedback(null);
    try {
      const response = await subjectService.createSubject({
        code: newFolder.code,
        name: newFolder.title,
        description: newFolder.description || null,
      });
      const created = mapSubjectToFolderCard(response.data, folders.length, 'exam');
      const nextFolders = [created, ...folders];
      setFolders(nextFolders);
      syncMetrics(nextFolders);
      setIsCreateModalOpen(false);
      setFeedback({
        type: 'success',
        message: `Đã tạo môn học "${created.title}" (${created.code}) thành công.`,
      });
    } catch (error) {
      setFeedback({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tạo môn học mới.'),
      });
    }
  };

  // Lọc & sắp xếp thư mục
  const filteredFolders = useMemo(() => {
    const list = folders.filter((folder) => {
      if (!searchTerm) return true;
      const lower = searchTerm.toLowerCase();
      return (
        folder.title.toLowerCase().includes(lower) ||
        folder.code.toLowerCase().includes(lower) ||
        folder.description.toLowerCase().includes(lower)
      );
    });

    return sortOrder === 'oldest' ? [...list].reverse() : list;
  }, [folders, searchTerm, sortOrder]);

  return (
    <div className="qb-folders-page">
      {/* 1. Header & Breadcrumbs Quản lý đề thi */}
      <div className="qb-top-header">
        <nav aria-label="Breadcrumb" className="qb-breadcrumbs">
          <span className="qb-breadcrumb-item">Quản lý đề thi</span>
          <span className="qb-breadcrumb-separator" aria-hidden="true">
            <IconArrowRight width={4.93} height={8} color="#76777D" />
          </span>
          <span className="qb-breadcrumb-item active">Thư mục chuyên môn</span>
        </nav>

        <div className="qb-heading-action-row">
          <div className="qb-title-desc-block">
            <h1 className="qb-page-title">Quản lý đề thi</h1>
            <p className="qb-page-description">
              Hệ thống ma trận và kho đề thi chuẩn hóa phân theo môn học và cấu trúc ma trận kiểm tra
            </p>
          </div>

          <div className="qb-toolbar-controls">
            <button
              type="button"
              className="qb-btn qb-btn-primary"
              onClick={() => setIsCreateModalOpen(true)}
              title="Tạo thư mục môn học mới"
            >
              <IconPlus width={15} height={12} color="#FFFFFF" />
              <span>Tạo thư mục mới</span>
            </button>
          </div>
        </div>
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

      {/* 2. Key Metrics / Pulse */}
      <QuestionBankKpiCards metrics={metrics} />

      {/* 3. Filter & Search Bar */}
      <QuestionBankFilterBar
        searchTerm={searchTerm}
        onSearchChange={setSearchTerm}
        sortOrder={sortOrder}
        onSortChange={() => setSortOrder((prev) => (prev === 'newest' ? 'oldest' : 'newest'))}
        viewMode={viewMode}
        onViewModeChange={setViewMode}
      />

      {/* 4. Folders Grid */}
      {isLoading ? (
        <div style={{ padding: '32px', textAlign: 'center', color: '#64748B' }}>
          Đang tải danh sách môn học từ máy chủ...
        </div>
      ) : filteredFolders.length === 0 ? (
        <div style={{ padding: '32px', textAlign: 'center', color: '#64748B' }}>
          Chưa có môn học nào. Hãy nhấn &ldquo;Tạo thư mục mới&rdquo; để thêm môn học đầu tiên.
        </div>
      ) : (
        <div className="qb-folders-grid">
          {filteredFolders.map((folder) => (
            <SubjectFolderCard
              key={folder.id}
              folder={folder}
              onOpenFolder={handleOpenFolder}
              onDeleteFolder={handleOpenDeleteModal}
            />
          ))}
        </div>
      )}

      {/* 5. Bottom Analytics */}
      <div className="qb-bottom-split-row">
        <RecentFoldersWidget
          recentFolders={folders.slice(0, 3).map((f) => ({
            id: f.id,
            title: `${f.code} • ${f.title}`,
            desc: `${f.chaptersCount ?? 0} chương • ${f.totalQuestions}`,
            time: f.createdAt ? new Date(f.createdAt).toLocaleDateString('vi-VN') : 'Mới nhất',
            iconColor: f.accentColor,
          }))}
          onOpenFolder={handleOpenFolder}
          onViewAllHistory={() => fetchSubjects()}
        />

        <ContributionChartWidget
          analytics={EXAM_CONTRIBUTION_ANALYTICS}
          onOpenKpiDetail={() => alert('Xem chi tiết thống kê soạn đề thi')}
        />
      </div>

      {/* 6. Modal Tạo thư mục */}
      <CreateFolderModal
        isOpen={isCreateModalOpen}
        onClose={() => setIsCreateModalOpen(false)}
        onSubmit={handleSubmitCreateFolder}
      />

      {/* 7. Modal Xóa thư mục */}
      <DeleteFolderModal
        isOpen={deleteModalState.isOpen}
        folder={deleteModalState.folder}
        foldersList={folders}
        onFolderChange={(selectedFolder) =>
          setDeleteModalState((prev) => ({ ...prev, folder: selectedFolder }))
        }
        onConfirm={handleConfirmDelete}
        onCancel={() => setDeleteModalState({ isOpen: false, folder: null })}
      />
    </div>
  );
}
