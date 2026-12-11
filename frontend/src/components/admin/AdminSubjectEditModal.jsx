import { useState, useEffect } from 'react';
import { extractApiErrorMessage } from '../../services/apiClient';
import { userService } from '../../services/userService';
import '../../pages/admin/subjects/admin-subject-edit.css';

export default function AdminSubjectEditModal({
  isOpen,
  onClose,
  subject,
  onSave,
}) {
  const [owners, setOwners] = useState([]);
  const [ownersLoading, setOwnersLoading] = useState(true);
  const [ownersError, setOwnersError] = useState('');
  const [saveError, setSaveError] = useState('');
  const [isSaving, setIsSaving] = useState(false);
  const [formData, setFormData] = useState(() => ({
    name: subject?.name || '',
    code: subject?.code || '',
    created_by: subject?.created_by ? String(subject.created_by) : '',
    description: subject?.description || '',
  }));

  useEffect(() => {
    let isMounted = true;
    userService.getUsers({ per_page: 100 })
      .then(({ users }) => {
        if (isMounted) {
          setOwners(users);
          setOwnersError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setOwnersError(extractApiErrorMessage(error, 'Không thể tải danh sách người sở hữu.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setOwnersLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  if (!isOpen) return null;

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!formData.name.trim() || !formData.code.trim() || !formData.created_by) {
      setSaveError('Vui lòng nhập tên, mã môn học và chọn người sở hữu.');
      return;
    }

    const owner = owners.find((user) => String(user.id) === String(formData.created_by));
    setSaveError('');
    setIsSaving(true);
    try {
      await onSave({
        ...formData,
        created_by: Number(formData.created_by),
        owner: owner?.name || '',
      });
      onClose();
    } catch (error) {
      setSaveError(extractApiErrorMessage(error, 'Không thể lưu môn học.'));
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className="edit-subject-overlay" onClick={() => !isSaving && onClose()}>
      <div
        className="edit-subject-card"
        onClick={(e) => e.stopPropagation()}
      >
        {/* Top subtle accent bar */}
        <div className="edit-subject-accent-bar" />

        {/* 1. Header (36px) */}
        <div className="edit-subject-header">
          <h2 className="edit-subject-title">Chỉnh sửa môn học trong ngân hàng câu hỏi</h2>
          <button
            type="button"
            className="btn-close-edit-subject"
            onClick={onClose}
            disabled={isSaving}
            title="Đóng cửa sổ"
          >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        {/* 2. Form Grid (706x304px) */}
        <form onSubmit={handleSubmit} className="edit-subject-form">
          {/* Tên môn học và mã học phần */}
          <div className="edit-subject-row-1">
            {/* Tên môn học */}
            <div className="edit-subject-field">
              <label className="edit-subject-label">Tên môn học</label>
              <input
                type="text"
                className="edit-subject-input"
                value={formData.name}
                onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                required
                placeholder="Nhập tên môn học..."
              />
            </div>

            {/* Mã môn học */}
            <div className="edit-subject-field">
              <label className="edit-subject-label">Mã môn học</label>
              <input
                type="text"
                className="edit-subject-input code-input"
                value={formData.code}
                onChange={(e) => setFormData({ ...formData, code: e.target.value })}
                required
                placeholder="Ví dụ: IT4043"
              />
            </div>
          </div>

          {/* Người sở hữu */}
          <div className="edit-subject-field">
            <label className="edit-subject-label">Người sở hữu</label>
            <select
              className="edit-subject-input"
              value={formData.created_by}
              onChange={(e) => setFormData({ ...formData, created_by: e.target.value })}
              required
              disabled={ownersLoading || owners.length === 0}
            >
              <option value="">
                {ownersLoading ? 'Đang tải người dùng...' : 'Chọn người sở hữu'}
              </option>
              {owners.map((owner) => (
                <option key={owner.id} value={owner.id}>
                  {owner.name} ({owner.email})
                </option>
              ))}
            </select>
            {ownersError && <span className="subject-owner-error">{ownersError}</span>}
          </div>

          {/* Mô tả */}
          <div className="edit-subject-field">
            <label className="edit-subject-label">Mô tả</label>
            <textarea
              className="edit-subject-textarea"
              value={formData.description}
              onChange={(e) => setFormData({ ...formData, description: e.target.value })}
              placeholder="Nhập mô tả chi tiết môn học..."
              rows={3}
            />
          </div>
          {saveError && <span className="subject-owner-error">{saveError}</span>}

          {/* 3. Footer Buttons */}
          <div className="edit-subject-footer">
            <button
              type="button"
              className="btn-edit-subject-cancel"
              onClick={onClose}
              disabled={isSaving}
            >
              Hủy
            </button>
            <button
              type="submit"
              className="btn-edit-subject-save"
              disabled={isSaving || ownersLoading}
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>{isSaving ? 'Đang lưu...' : 'Lưu thay đổi'}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

