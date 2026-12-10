import { useState, useMemo, useEffect, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import QuestionBankHeader from './QuestionBankHeader';
import QuestionBankKpiCards from './QuestionBankKpiCards';
import QuestionBankFilterBar from './QuestionBankFilterBar';
import SubjectFolderCard from './SubjectFolderCard';
import RecentFoldersWidget from './RecentFoldersWidget';
import ContributionChartWidget from './ContributionChartWidget';
import CreateFolderModal from './CreateFolderModal';
import DeleteFolderModal from './DeleteFolderModal';
import {
  QUESTION_METRICS,
  RECENT_ACCESSED_FOLDERS,
  CONTRIBUTION_ANALYTICS,
} from './questionBankData';
import {
  subjectService,
  mapSubjectToFolderCard,
} from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './question-bank.css';

/**
 * QuestionBankFolders - Màn hình Thư mục môn học (Ngân hàng câu hỏi)
 * Route: /teacher/questions
 */
export default function QuestionBankFolders() {
  const navigate = useNavigate();
  const [folders, setFolders] = useState([]);
  const [metrics, setMetrics] = useState(QUESTION_METRICS);
  const [searchTerm, setSearchTerm] = useState('');
  const [sortOrder, setSortOrder] = useState('newest');
  const [viewMode, setViewMode] = useState('grid');
  const [isLoading, setIsLoading] = useState(true);
  const [feedback, setFeedback] = useState(null);

  // Modal states
  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
  const [deleteModalState, setDeleteModalState] = useState({
    isOpen: false,
    folder: null,
  });

  const syncMetrics = useCallback((mappedFolders) => {
    const totalQuestions = mappedFolders.reduce((sum, item) => sum + (item.questionsCount || 0), 0);
    setMetrics((prev) => ({
      ...prev,
      totalFolders: {
        ...prev.totalFolders,
        value: String(mappedFolders.length).padStart(2, '0'),
        subtext: `${mappedFolders.length} môn trên hệ thống`,
      },
      totalQuestions: {
        ...prev.totalQuestions,
        value: totalQuestions.toLocaleString('vi-VN'),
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
      const mapped = rows.map((item, idx) => mapSubjectToFolderCard(item, idx, 'question'));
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

  // Xử lý mở thư mục môn học (chuyển sang Màn hình Danh sách chương)
  const handleOpenFolder = (folderId) => {
    navigate(`/teacher/questions/${folderId}`);
  };

  // Mở popup xác nhận xóa thư mục
  const handleOpenDeleteModal = (targetFolder) => {
    setDeleteModalState({
      isOpen: true,
      folder: targetFolder || folders[0] || null,
    });
  };

  // Xác nhận xóa thư mục môn học trên API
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

  // Mở popup tạo thư mục mới
  const handleOpenCreateModal = () => {
    setIsCreateModalOpen(true);
  };

  // Xác nhận tạo môn học mới trên API
  const handleSubmitCreateFolder = async (newFolder) => {
    setFeedback(null);
    try {
      const response = await subjectService.createSubject({
        code: newFolder.code,
        name: newFolder.title,
        description: newFolder.description || null,
      });
      const created = mapSubjectToFolderCard(response.data, folders.length, 'question');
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
      {/* 1. Top Navigation & Breadcrumbs */}
      <QuestionBankHeader
        onDeleteFolder={() => handleOpenDeleteModal(folders[0])}
        onCreateFolder={handleOpenCreateModal}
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

      {/* 2. Key Metrics / Academic Pulse */}
      <QuestionBankKpiCards metrics={metrics} />

      {/* 3. Filter & Fast Search Bar */}
      <QuestionBankFilterBar
        searchTerm={searchTerm}
        onSearchChange={setSearchTerm}
        sortOrder={sortOrder}
        onSortChange={() => setSortOrder((prev) => (prev === 'newest' ? 'oldest' : 'newest'))}
        viewMode={viewMode}
        onViewModeChange={setViewMode}
      />

      {/* 4. Folder Grid (Subject Folder Cards) */}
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

      {/* 5. Bottom Analytics & Recent Activity Split */}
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
          analytics={CONTRIBUTION_ANALYTICS}
          onOpenKpiDetail={() => alert('Xem chi tiết chỉ số KPI biên soạn')}
        />
      </div>

      {/* 6. Popup Tạo thư mục môn học mới */}
      <CreateFolderModal
        isOpen={isCreateModalOpen}
        onClose={() => setIsCreateModalOpen(false)}
        onSubmit={handleSubmitCreateFolder}
      />

      {/* 7. Popup Xác nhận xóa thư mục */}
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
