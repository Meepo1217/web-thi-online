import { useState, useEffect } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { subjectService } from '../../../services/adminSubjectService';
import { userService } from '../../../services/userService';
import './admin-subject-edit.css';

const EMPTY_SUBJECT = {
  code: '',
  name: '',
  created_by: '',
  description: '',
};

export default function AdminSubjectEdit() {
  const { subjectId } = useParams();
  const navigate = useNavigate();

  const [formData, setFormData] = useState({ ...EMPTY_SUBJECT });
  const [owners, setOwners] = useState([]);
  const [ownersLoading, setOwnersLoading] = useState(true);
  const [ownersError, setOwnersError] = useState('');
  const [toastMessage, setToastMessage] = useState(null);
  const [subjectLoading, setSubjectLoading] = useState(Boolean(subjectId));
  const [formError, setFormError] = useState('');
  const [isSaving, setIsSaving] = useState(false);

  useEffect(() => {
    if (!subjectId) {
      return undefined;
    }

    let isMounted = true;
    subjectService.getSubject(subjectId)
      .then((subject) => {
        if (isMounted) {
          setFormData({
            code: subject.code,
            name: subject.name,
            created_by: subject.created_by ? String(subject.created_by) : '',
            description: subject.description || '',
          });
          setFormError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setFormError(extractApiErrorMessage(error, 'Không thể tải thông tin môn học.'));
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

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => {
      setToastMessage(null);
    }, 3200);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!formData.name.trim() || !formData.code.trim() || !formData.created_by) {
      setFormError('Vui lòng nhập tên, mã môn học và chọn người sở hữu.');
      return;
    }

    setFormError('');
    setIsSaving(true);
    try {
      const payload = {
        code: formData.code.trim(),
        name: formData.name.trim(),
        created_by: Number(formData.created_by),
        description: formData.description.trim(),
      };
      const savedSubject = subjectId
        ? await subjectService.updateSubject(subjectId, payload)
        : await subjectService.createSubject(payload);
      showToast(`Đã lưu môn học ${savedSubject.code} thành công!`);
      navigate(`/admin/subjects/${savedSubject.id}`);
    } catch (error) {
      setFormError(extractApiErrorMessage(error, 'Không thể lưu môn học.'));
    } finally {
      setIsSaving(false);
    }
  };

  const returnPath = subjectId ? `/admin/subjects/${subjectId}` : '/admin/subjects';

  return (
    <div
      style={{
        padding: '32px 40px',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        gap: '24px',
        width: '100%',
        boxSizing: 'border-box',
      }}
    >
      {/* Toast thông báo */}
      {toastMessage && (
        <div
          style={{
            position: 'fixed',
            bottom: '24px',
            right: '24px',
            background: '#0B1C30',
            color: '#FFFFFF',
            padding: '12px 20px',
            borderRadius: '8px',
            boxShadow: '0 8px 24px rgba(0,0,0,0.18)',
            zIndex: 9999,
            fontSize: '13.5px',
            fontWeight: 500,
          }}
        >
          {toastMessage}
        </div>
      )}

      {/* Breadcrumb quay lại */}
      <div style={{ width: '786px', maxWidth: '100%' }}>
        <Link
          to={returnPath}
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            color: '#2563EB',
            textDecoration: 'none',
            fontSize: '13px',
            fontWeight: 500,
          }}
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
          </svg>
          <span>Quay lại ngân hàng câu hỏi</span>
        </Link>
      </div>

      {/* Thẻ 786px theo đúng Figma */}
      <div className="edit-subject-card">
        {/* Top subtle accent bar */}
        <div className="edit-subject-accent-bar" />

        {/* 1. Header (36px) */}
        <div className="edit-subject-header">
          <h2 className="edit-subject-title">
            {subjectId ? 'Chỉnh sửa môn học trong ngân hàng câu hỏi' : 'Thêm môn học vào ngân hàng câu hỏi'}
          </h2>
        </div>

        {/* 2. Form Grid (706x304px) */}
        <form onSubmit={handleSubmit} className="edit-subject-form">
          {subjectLoading && <span>Đang tải thông tin môn học...</span>}
          {formError && <span className="subject-owner-error">{formError}</span>}
          {/* Tên môn học và mã môn học */}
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

          {/* 3. Footer Buttons */}
          <div className="edit-subject-footer">
            <button
              type="button"
              className="btn-edit-subject-cancel"
              onClick={() => navigate(returnPath)}
            >
              Hủy
            </button>
            <button
              type="submit"
              className="btn-edit-subject-save"
              disabled={isSaving || subjectLoading || ownersLoading}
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

