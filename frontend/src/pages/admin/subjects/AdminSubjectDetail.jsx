import { useEffect, useState } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import AdminSubjectEditModal from '../../../components/admin/AdminSubjectEditModal';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { subjectService } from '../../../services/subjectService';
import './admin-subject-detail.css';

export default function AdminSubjectDetail() {
  const { subjectId } = useParams();
  const navigate = useNavigate();

  const [subject, setSubject] = useState(null);
  const [subjectLoading, setSubjectLoading] = useState(true);
  const [subjectError, setSubjectError] = useState('');
  const [toastMessage, setToastMessage] = useState(null);
  const [isDeleting, setIsDeleting] = useState(false);

  // State Modal Môn học
  const [isEditSubjectModalOpen, setIsEditSubjectModalOpen] = useState(false);
  // State Modal Chương
  const [isChapterModalOpen, setIsChapterModalOpen] = useState(false);
  const [editingChapter, setEditingChapter] = useState(null);
  const [chapterFormData, setChapterFormData] = useState({
    title: '',
    questions: 15,
  });

  // State Modal Xóa
  const [deleteTarget, setDeleteTarget] = useState(null); // { type: 'subject' | 'chapter', data }

  useEffect(() => {
    let isMounted = true;
    subjectService.getSubject(subjectId)
      .then((loadedSubject) => {
        if (isMounted) {
          setSubject({ ...loadedSubject, chapters: [] });
          setSubjectError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setSubjectError(extractApiErrorMessage(error, 'Không thể tải thông tin môn học.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setSubjectLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, [subjectId]);

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => {
      setToastMessage(null);
    }, 3200);
  };

  // Mở modal sửa môn học
  const handleOpenEditSubject = () => {
    setIsEditSubjectModalOpen(true);
  };

  // Mở modal thêm chương
  const handleOpenAddChapter = () => {
    setEditingChapter(null);
    setChapterFormData({
      title: `Chương ${subject.chapters.length + 1}: `,
      questions: 15,
    });
    setIsChapterModalOpen(true);
  };

  // Mở modal sửa chương
  const handleOpenEditChapter = (ch) => {
    setEditingChapter(ch);
    setChapterFormData({
      title: ch.title,
      questions: ch.questions,
    });
    setIsChapterModalOpen(true);
  };

  // Lưu chương
  const handleSaveChapter = (e) => {
    e.preventDefault();
    if (!chapterFormData.title.trim()) {
      showToast('Vui lòng nhập tên chương!');
      return;
    }

    if (editingChapter) {
      setSubject((prev) => ({
        ...prev,
        chapters: prev.chapters.map((item) =>
          item.id === editingChapter.id
            ? { ...item, title: chapterFormData.title, questions: Number(chapterFormData.questions) }
            : item
        ),
      }));
      showToast(`Đã cập nhật "${chapterFormData.title}"!`);
    } else {
      const newCh = {
        id: `CH-${Date.now()}`,
        title: chapterFormData.title,
        questions: Number(chapterFormData.questions) || 0,
      };
      setSubject((prev) => ({
        ...prev,
        chapters: [...prev.chapters, newCh],
      }));
      showToast(`Đã thêm mới "${chapterFormData.title}"!`);
    }

    setIsChapterModalOpen(false);
  };

  // Xác nhận xóa
  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;

    if (deleteTarget.type === 'chapter') {
      setSubject((prev) => ({
        ...prev,
        chapters: prev.chapters.filter((ch) => ch.id !== deleteTarget.data.id),
      }));
      showToast(`Đã xóa "${deleteTarget.data.title}" thành công.`);
      setDeleteTarget(null);
    } else if (deleteTarget.type === 'subject') {
      setIsDeleting(true);
      try {
        await subjectService.deleteSubject(subject.id);
        showToast(`Đã xóa môn học ${subject.name} khỏi hệ thống.`);
        navigate('/admin/subjects');
      } catch (error) {
        showToast(extractApiErrorMessage(error, 'Không thể xóa môn học.'));
        setDeleteTarget(null);
      } finally {
        setIsDeleting(false);
      }
    }
  };

  if (subjectLoading) {
    return <div className="admin-subject-detail-container">Đang tải thông tin môn học...</div>;
  }

  if (subjectError || !subject) {
    return (
      <div className="admin-subject-detail-container">
        <p>{subjectError || 'Không tìm thấy môn học.'}</p>
        <Link to="/admin/subjects">Quay lại ngân hàng câu hỏi</Link>
      </div>
    );
  }

  return (
    <div className="admin-subject-detail-container">
      {/* Toast thông báo */}
      {toastMessage && (
        <div className="subject-detail-toast">
          {toastMessage}
        </div>
      )}

      {/* 1. Breadcrumb điều hướng */}
      <div className="subject-detail-breadcrumb">
        <Link to="/admin/subjects" className="subject-detail-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
          </svg>
          <span>Quay lại ngân hàng câu hỏi</span>
        </Link>
        <span>/</span>
        <span>{subject.name}</span>
      </div>

      {/* 2. Course Hero Card / Banner Block (944x181px) */}
      <div className="subject-hero-card">
        <div className="subject-hero-card__top">
          <div className="subject-hero-card__left">
            <div className="subject-hero-card__title-row">
              <h1 className="subject-hero-card__title">{subject.name}</h1>
              <span className="subject-hero-card__badge">{subject.code}</span>
            </div>
            <p className="subject-hero-card__desc">{subject.description}</p>
          </div>

          {/* Action Buttons: Sửa & Xóa môn học */}
          <div className="subject-hero-card__actions">
            {/* Nút Sửa môn học */}
            <button
              type="button"
              className="btn-subject-action edit-action"
              title="Chỉnh sửa môn học"
              onClick={handleOpenEditSubject}
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M12 20h9" />
                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
              </svg>
            </button>

            {/* Nút Xóa môn học */}
            <button
              type="button"
              className="btn-subject-action delete-action"
              title="Xóa môn học"
              onClick={() => setDeleteTarget({ type: 'subject', data: subject })}
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <polyline points="3 6 5 6 21 6" />
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      {/* 3. Main Course Stream Layout / Chapters Stream (944px width) */}
      <div className="subject-chapters-stream">
        {/* Section Toolbar Header */}
        <div className="subject-chapters-toolbar">
          <div className="subject-chapters-toolbar__left">
            <span className="subject-chapters-toolbar__icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
            </span>
            <span className="subject-chapters-toolbar__title">DANH SÁCH CÁC CHƯƠNG</span>
          </div>
          <span className="subject-chapters-toolbar__count">
            Tổng số: {subject.chapters.length} chương
          </span>
        </div>

        {/* Danh sách các thẻ chương */}
        {subject.chapters.map((ch) => (
          <div key={ch.id} className="subject-chapter-card">
            <div className="subject-chapter-card__left">
              {/* Folder/Book Icon */}
              <div className="subject-chapter-card__icon-box">
                <svg width="20" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z" />
                </svg>
              </div>

              {/* Tên chương & Số câu hỏi */}
              <div className="subject-chapter-card__info">
                <h3
                  className="subject-chapter-card__title"
                  title="Nhấn để xem ngân hàng câu hỏi của chương"
                  onClick={() => showToast(`Mở danh sách câu hỏi: ${ch.title}`)}
                >
                  {ch.title}
                </h3>
                <div className="subject-chapter-card__meta">
                  <span className="subject-chapter-card__question-icon">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                      <circle cx="12" cy="12" r="10" />
                      <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                      <line x1="12" y1="17" x2="12.01" y2="17" />
                    </svg>
                  </span>
                  <span className="subject-chapter-card__question-count">
                    {ch.questions} câu hỏi
                  </span>
                </div>
              </div>
            </div>

            {/* Cụm nút sửa & xóa chương */}
            <div className="subject-chapter-card__actions">
              <button
                type="button"
                className="btn-subject-action edit-action"
                title="Chỉnh sửa chương"
                onClick={() => handleOpenEditChapter(ch)}
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M12 20h9" />
                  <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                </svg>
              </button>
              <button
                type="button"
                className="btn-subject-action delete-action"
                title="Xóa chương"
                onClick={() => setDeleteTarget({ type: 'chapter', data: ch })}
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <polyline points="3 6 5 6 21 6" />
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                </svg>
              </button>
            </div>
          </div>
        ))}

        {/* Nút Thêm chương mới nét đứt (56px) */}
        <button
          type="button"
          className="btn-add-chapter-dashed"
          onClick={handleOpenAddChapter}
        >
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
          </svg>
          <span>Thêm chương mới</span>
        </button>
      </div>

      {/* Modal Sửa Môn Học chuẩn Figma Auto Layout */}
      {isEditSubjectModalOpen && (
        <AdminSubjectEditModal
          isOpen={isEditSubjectModalOpen}
          onClose={() => setIsEditSubjectModalOpen(false)}
          subject={subject}
          onSave={async (updatedData) => {
            const updatedSubject = await subjectService.updateSubject(subject.id, {
              name: updatedData.name.trim(),
              code: updatedData.code.trim(),
              description: updatedData.description.trim(),
              created_by: Number(updatedData.created_by),
            });
            setSubject((previousSubject) => ({
              ...updatedSubject,
              chapters: previousSubject.chapters,
            }));
            showToast(`Đã lưu thay đổi cho môn học ${updatedData.code}!`);
          }}
        />
      )}

      {/* Modal Thêm / Sửa Chương */}
      {isChapterModalOpen && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(15, 23, 42, 0.45)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 9999,
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '16px',
              padding: '24px',
              maxWidth: '480px',
              width: '90%',
              boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1)',
            }}
          >
            <h3 style={{ margin: '0 0 16px', fontSize: '18px', color: '#0F172A', fontWeight: 700 }}>
              {editingChapter ? 'Chỉnh sửa chương' : 'Thêm chương mới'}
            </h3>
            <form onSubmit={handleSaveChapter} style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
              <div>
                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                  Tên chương
                </label>
                <input
                  type="text"
                  value={chapterFormData.title}
                  onChange={(e) => setChapterFormData({ ...chapterFormData, title: e.target.value })}
                  placeholder="Ví dụ: Chương 1: Giới thiệu tổng quan..."
                  style={{
                    width: '100%',
                    height: '40px',
                    borderRadius: '8px',
                    border: '1px solid #CBD5E1',
                    padding: '0 12px',
                    fontSize: '14px',
                    boxSizing: 'border-box',
                  }}
                  required
                />
              </div>

              <div>
                <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#334155', marginBottom: '6px' }}>
                  Số lượng câu hỏi dự kiến
                </label>
                <input
                  type="number"
                  min="0"
                  value={chapterFormData.questions}
                  onChange={(e) => setChapterFormData({ ...chapterFormData, questions: e.target.value })}
                  style={{
                    width: '100%',
                    height: '40px',
                    borderRadius: '8px',
                    border: '1px solid #CBD5E1',
                    padding: '0 12px',
                    fontSize: '14px',
                    boxSizing: 'border-box',
                  }}
                />
              </div>

              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px', marginTop: '8px' }}>
                <button
                  type="button"
                  onClick={() => setIsChapterModalOpen(false)}
                  style={{
                    padding: '8px 16px',
                    borderRadius: '8px',
                    border: '1px solid #CBD5E1',
                    background: '#FFFFFF',
                    cursor: 'pointer',
                    fontWeight: 600,
                    fontSize: '13px',
                  }}
                >
                  Hủy
                </button>
                <button
                  type="submit"
                  style={{
                    padding: '8px 20px',
                    borderRadius: '8px',
                    border: 'none',
                    background: '#0051D5',
                    color: '#FFFFFF',
                    cursor: 'pointer',
                    fontWeight: 600,
                    fontSize: '13px',
                  }}
                >
                  {editingChapter ? 'Lưu thay đổi' : 'Thêm chương'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Xác nhận Xóa */}
      {deleteTarget && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(15, 23, 42, 0.45)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            zIndex: 9999,
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '16px',
              padding: '24px',
              maxWidth: '420px',
              width: '90%',
              boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1)',
            }}
          >
            <h3 style={{ margin: '0 0 12px', fontSize: '18px', color: '#BA1A1A', fontWeight: 700 }}>
              {deleteTarget.type === 'subject' ? 'Xác nhận xóa môn học?' : 'Xác nhận xóa chương?'}
            </h3>
            <p style={{ margin: '0 0 20px', fontSize: '14px', color: '#475569', lineHeight: 1.5 }}>
              {deleteTarget.type === 'subject'
                ? `Bạn có chắc chắn muốn xóa môn học "${deleteTarget.data.name}" (${deleteTarget.data.code})? Hành động này không thể hoàn tác.`
                : `Bạn có chắc chắn muốn xóa "${deleteTarget.data.title}"? Các câu hỏi thuộc chương này sẽ không còn liên kết.`}
            </p>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
              <button
                type="button"
                onClick={() => setDeleteTarget(null)}
                disabled={isDeleting}
                style={{
                  padding: '8px 16px',
                  borderRadius: '8px',
                  border: '1px solid #CBD5E1',
                  background: '#FFFFFF',
                  cursor: 'pointer',
                  fontWeight: 600,
                  fontSize: '13px',
                }}
              >
                Hủy
              </button>
              <button
                type="button"
                onClick={handleConfirmDelete}
                disabled={isDeleting}
                style={{
                  padding: '8px 16px',
                  borderRadius: '8px',
                  border: 'none',
                  background: '#BA1A1A',
                  color: '#FFFFFF',
                  cursor: 'pointer',
                  fontWeight: 600,
                  fontSize: '13px',
                }}
              >
                Xác nhận                 {isDeleting ? 'Đang xóa...' : 'Xóa'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

