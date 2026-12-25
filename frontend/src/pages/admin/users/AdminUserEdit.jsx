import { useState, useEffect, useRef } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { userService } from '../../../services/userService';
import { extractApiErrorMessage } from '../../../services/apiClient';
import './admin-user-edit.css';

const EMPTY_USER = {
  id: '',
  name: '',
  fullname: '',
  initials: 'U',
  email: '',
  phone: '',
  role: 'Thí sinh',
  gender: 'Nam',
  status: 'active',
  createdAtFull: '—',
  updatedAtFull: '—',
};

export default function AdminUserEdit() {
  const { userId } = useParams();
  const navigate = useNavigate();
  const avatarInputRef = useRef(null);

  const [userData, setUserData] = useState(EMPTY_USER);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [loadError, setLoadError] = useState(null);
  const [avatarFile, setAvatarFile] = useState(null);
  const [avatarPreview, setAvatarPreview] = useState(null);

  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    role: 'Thí sinh',
    gender: 'Nam',
    status: 'active',
    newPassword: '',
    confirmPassword: '',
  });

  useEffect(() => {
    let active = true;
    const fetchUser = async () => {
      setIsLoading(true);
      setLoadError(null);
      try {
        const fetched = await userService.getUser(userId);
        if (!active) {
          return;
        }
        const normalized = {
          ...fetched,
          role: fetched.roleVi || fetched.role,
          phone: fetched.phone || '',
        };
        setUserData(normalized);
        setFormData({
          name: normalized.name,
          email: normalized.email,
          phone: normalized.phone,
          role: normalized.role,
          gender: normalized.gender || 'Nam',
          status: normalized.status || 'active',
          newPassword: '',
          confirmPassword: '',
        });
      } catch (error) {
        if (active) {
          setLoadError(extractApiErrorMessage(error, 'Không thể tải thông tin tài khoản.'));
        }
      } finally {
        if (active) {
          setIsLoading(false);
        }
      }
    };
    if (userId) {
      fetchUser();
    }
    return () => {
      active = false;
    };
  }, [userId]);

  const [showNewPassword, setShowNewPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [toastMessage, setToastMessage] = useState(null);
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const validateEditField = (field, value) => {
    const text = typeof value === 'string' ? value.trim() : '';
    if (field === 'name') {
      return text ? '' : 'Vui lòng nhập họ và tên.';
    }
    if (field === 'phone') {
      if (!text) return '';
      return /^0\d{9,10}$/.test(text.replace(/\s/g, ''))
        ? ''
        : 'Số điện thoại phải gồm 10-11 chữ số và bắt đầu bằng 0.';
    }
    if (field === 'newPassword') {
      if (!value) return '';
      if (value.length < 8) return 'Mật khẩu mới phải có ít nhất 8 ký tự.';
      if (!/[A-Z]/.test(value) || !/[a-z]/.test(value) || !/\d/.test(value)) {
        return 'Mật khẩu phải có chữ hoa, chữ thường và chữ số.';
      }
      return '';
    }
    if (field === 'confirmPassword') {
      if (!formData.newPassword) return '';
      if (!value) return 'Vui lòng xác nhận mật khẩu mới.';
      return value === formData.newPassword ? '' : 'Xác nhận mật khẩu mới không khớp.';
    }
    return '';
  };

  const updateEditField = (field, value) => {
    setFormData((current) => ({ ...current, [field]: value }));
    if (Object.prototype.hasOwnProperty.call(fieldErrors, field)) {
      setFieldErrors((current) => ({ ...current, [field]: validateEditField(field, value) }));
    }
    if (field === 'newPassword' && Object.prototype.hasOwnProperty.call(fieldErrors, 'confirmPassword')) {
      setFieldErrors((current) => ({
        ...current,
        confirmPassword:
          value === formData.confirmPassword ? '' : 'Xác nhận mật khẩu mới không khớp.',
      }));
    }
  };

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => {
      setToastMessage(null);
    }, 3200);
  };

  const handleAvatarChange = (event) => {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) {
      return;
    }

    if (!file.type.startsWith('image/')) {
      showToast('Vui lòng chọn tệp hình ảnh.');
      return;
    }

    if (file.size > 2 * 1024 * 1024) {
      showToast('Kích thước ảnh tối đa là 2MB!');
      return;
    }

    setAvatarFile(file);
    const reader = new FileReader();
    reader.onload = () => {
      if (typeof reader.result === 'string') {
        setAvatarPreview(reader.result);
      }
    };
    reader.onerror = () => {
      setAvatarFile(null);
      setAvatarPreview(null);
      showToast('Không thể đọc ảnh đã chọn.');
    };
    reader.readAsDataURL(file);
  };

  // Sao chép mã người dùng
  const handleCopyCode = () => {
    navigator.clipboard.writeText(String(userData.id));
    showToast(`Đã sao chép mã ${userData.id} vào bộ nhớ tạm!`);
  };

  // Khóa / Mở khóa tài khoản
  const handleToggleBan = async () => {
    try {
      const updated = await userService.toggleUserStatus(userData.id);
      setUserData((prev) => ({ ...prev, status: updated.status }));
      setFormData((prev) => ({ ...prev, status: updated.status }));
      showToast(
        updated.status === 'banned'
          ? `Đã khóa tài khoản ${userData.name}.`
          : `Đã mở khóa tài khoản ${userData.name}.`
      );
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể cập nhật trạng thái tài khoản.'));
    }
  };

  // Xóa tài khoản
  const handleConfirmDelete = async () => {
    try {
      await userService.deleteUser(userData.id);
      setShowDeleteModal(false);
      showToast(`Đã xóa vĩnh viễn tài khoản ${userData.name}!`);
      setTimeout(() => {
        navigate('/admin/users');
      }, 900);
    } catch (error) {
      setShowDeleteModal(false);
      showToast(extractApiErrorMessage(error, 'Không thể xóa tài khoản.'));
    }
  };

  // Lưu biểu mẫu
  const handleSubmit = async (e) => {
    e.preventDefault();
    if (isSubmitting) {
      return;
    }

    const fields = ['name', 'phone', 'newPassword', 'confirmPassword'];
    const nextErrors = {};
    fields.forEach((field) => {
      const error = validateEditField(field, formData[field]);
      if (error) nextErrors[field] = error;
    });
    setFieldErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) return;

    setIsSubmitting(true);
    try {
      const updated = await userService.updateUser(
        userData.id,
        {
          name: formData.name,
          phone: formData.phone,
          role: formData.role,
          gender: formData.gender,
          status: formData.status,
          ...(formData.newPassword
            ? { newPassword: formData.newPassword, confirmPassword: formData.confirmPassword }
            : {}),
        },
        avatarFile
      );
      setUserData((prev) => ({
        ...prev,
        ...updated,
        role: updated.roleVi || updated.role,
      }));
      setAvatarFile(null);
      setAvatarPreview(null);
      showToast(`Cập nhật thông tin tài khoản ${updated.name} thành công!`);
      setTimeout(() => {
        navigate(`/admin/users/${userData.id}`);
      }, 900);
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể cập nhật tài khoản.'));
    } finally {
      setIsSubmitting(false);
    }
  };

  const isBanned = userData.status === 'banned';

  if (isLoading) {
    return (
      <div className="admin-user-edit-container">
        <p style={{ padding: '24px', color: '#64748B' }}>Đang tải thông tin tài khoản...</p>
      </div>
    );
  }

  if (loadError) {
    return (
      <div className="admin-user-edit-container">
        <Link to="/admin/users" className="user-edit-back-link">Quay lại Quản lý tài khoản</Link>
        <p style={{ padding: '24px', color: '#BA1A1A' }}>{loadError}</p>
      </div>
    );
  }

  return (
    <div className="admin-user-edit-container">
      {/* Toast Notification */}
      {toastMessage && (
        <div className="user-edit-toast">
          {toastMessage}
        </div>
      )}

      {/* 1. Header Trang & Breadcrumb */}
      <div className="user-edit-header">
        <Link to={`/admin/users/${userData.id}`} className="user-edit-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
          </svg>
          <span>Quay lại Hồ sơ người dùng</span>
        </Link>
        <h1 className="user-edit-title">Cập nhật tài khoản</h1>
      </div>

      {/* 2. Section - Card 1: User Profile Header Card (896x130px) */}
      <div className="user-edit-header-card">
        <div className="user-edit-header__left">
          {/* Avatar with Online/Active Badge */}
          <div className="user-edit-avatar-container">
            <button
              type="button"
              className="user-edit-avatar-large user-edit-avatar-button"
              onClick={() => avatarInputRef.current?.click()}
              disabled={isSubmitting}
              aria-label="Thay đổi ảnh đại diện"
              title="Thay đổi ảnh đại diện"
            >
              {avatarPreview || userData.avatar_url ? (
                <img src={avatarPreview || userData.avatar_url} alt="" />
              ) : (
                userData.initials
              )}
              <span className="user-edit-avatar-overlay">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M14 4h-4L8.5 6H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.5L14 4z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
                <span>Thay ảnh</span>
              </span>
            </button>
            <input
              ref={avatarInputRef}
              type="file"
              accept="image/*"
              onChange={handleAvatarChange}
              style={{ display: 'none' }}
            />
            <div
              className={`user-edit-avatar-status-badge ${isBanned ? 'banned' : ''}`}
              title={isBanned ? 'Đã bị khóa' : 'Đang hoạt động'}
            >
              {isBanned ? (
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <circle cx="12" cy="12" r="10" />
                  <line x1="15" y1="9" x2="9" y2="15" />
                  <line x1="9" y1="9" x2="15" y2="15" />
                </svg>
              ) : (
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="3">
                  <polyline points="20 6 9 17 4 12" />
                </svg>
              )}
            </div>
          </div>

          {/* User Code & Name */}
          <div className="user-edit-meta-info">
            <div className="user-edit-username-row">
              <h2 className="user-edit-username-text">{userData.name}</h2>
            </div>
            <div className="user-edit-code-row">
              <span className="user-edit-code-badge">{userData.id}</span>
              <button
                type="button"
                className="btn-edit-copy-code"
                title="Sao chép mã người dùng"
                onClick={handleCopyCode}
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
                  <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                </svg>
              </button>
            </div>
          </div>
        </div>

        {/* Action Buttons: Ban, View Profile, Delete */}
        <div className="user-edit-header__actions">
          {/* Nút Khóa / Mở khóa */}
          <button
            type="button"
            className={`btn-edit-header-action ${isBanned ? 'unban-action' : 'ban-action'}`}
            onClick={handleToggleBan}
          >
            {isBanned ? (
              <>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 9.9-1" />
                </svg>
                <span>Mở khóa</span>
              </>
            ) : (
              <>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <span>Khóa tài khoản</span>
              </>
            )}
          </button>

          {/* Nút Xem hồ sơ */}
          <button
            type="button"
            className="btn-edit-header-action"
            onClick={() => navigate(`/admin/users/${userData.id}`)}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
              <circle cx="12" cy="12" r="3" />
            </svg>
            <span>Xem hồ sơ</span>
          </button>

          {/* Nút Xóa */}
          <button
            type="button"
            className="btn-edit-header-action delete-action"
            onClick={() => setShowDeleteModal(true)}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <polyline points="3 6 5 6 21 6" />
              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
            </svg>
            <span>Xóa</span>
          </button>
        </div>
      </div>

      {/* 3. Section - Card 2: Main Personal Info & Password Form (896x947px) */}
      <form onSubmit={handleSubmit} className="user-edit-main-card" noValidate>
        {/* Sub-section 1: Personal Information (605px) */}
        <div className="user-edit-sub-section">
          {/* Header phân đoạn */}
          <div className="user-edit-sub-header">
            <div className="user-edit-sub-header__left">
              <span className="user-edit-sub-header__symbol">
                <svg width="12" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
              </span>
              <h3 className="user-edit-sub-header__title">Thông tin tài khoản</h3>
            </div>
          </div>

          {/* Grid 2 cột trường thông tin cá nhân */}
          <div className="user-edit-form-grid">
            {/* 1. Họ và tên */}
            <div className="user-edit-field">
              <label className="user-edit-label">Họ và tên</label>
              <input
                type="text"
                className={`user-edit-input ${fieldErrors.name ? 'invalid' : ''}`}
                value={formData.name}
                onChange={(e) => updateEditField('name', e.target.value)}
              />
              {fieldErrors.name && <span className="user-edit-field-error">{fieldErrors.name}</span>}
            </div>

            {/* 2. Địa chỉ Email */}
            <div className="user-edit-field">
              <label className="user-edit-label">Địa chỉ Email</label>
              <input
                type="email"
                className="user-edit-input read-only"
                value={formData.email}
                readOnly
                title="Email đăng ký của người dùng không thể tự do thay đổi"
              />
            </div>

            {/* 3. Số điện thoại */}
            <div className="user-edit-field">
              <label className="user-edit-label">Số điện thoại</label>
              <input
                type="tel"
                className={`user-edit-input ${fieldErrors.phone ? 'invalid' : ''}`}
                value={formData.phone}
                onChange={(e) => updateEditField('phone', e.target.value)}
              />
              {fieldErrors.phone && <span className="user-edit-field-error">{fieldErrors.phone}</span>}
            </div>

            {/* 4. Vai trò */}
            <div className="user-edit-field">
              <label className="user-edit-label">Vai trò</label>
              <select
                className="user-edit-select"
                value={formData.role}
                onChange={(e) => setFormData({ ...formData, role: e.target.value })}
              >
                <option value="Thí sinh">Thí sinh</option>
                <option value="Sinh viên">Sinh viên</option>
                <option value="Giảng viên">Giảng viên</option>
                <option value="Quản trị viên">Quản trị viên</option>
              </select>
            </div>

            {/* 6. Giới tính (3 Radio Options) */}
            <div className="user-edit-field">
              <label className="user-edit-label">Giới tính</label>
              <div className="user-edit-radio-group">
                {['Nam', 'Nữ', 'Khác'].map((opt) => (
                  <label key={opt} className="user-edit-radio-label">
                    <input
                      type="radio"
                      name="gender"
                      value={opt}
                      checked={formData.gender === opt}
                      onChange={(e) => setFormData({ ...formData, gender: e.target.value })}
                      className="user-edit-radio-input"
                    />
                    <span>{opt}</span>
                  </label>
                ))}
              </div>
            </div>

            {/* 7. Trạng thái */}
            <div className="user-edit-field">
              <label className="user-edit-label">Trạng thái</label>
              <div className="user-edit-status-box">
                <span className={`user-edit-status-dot ${isBanned ? 'banned' : ''}`} />
                <span className={`user-edit-status-text ${isBanned ? 'banned' : ''}`}>
                  {isBanned ? 'Bị khóa' : 'Đang hoạt động'}
                </span>
              </div>
            </div>

            {/* 8. Ngày tạo */}
            <div className="user-edit-field">
              <label className="user-edit-label">Ngày tạo</label>
              <div className="user-edit-timestamp-text">{userData.createdAtFull || userData.createdAt}</div>
            </div>

            {/* 9. Cập nhật lần cuối */}
            <div className="user-edit-field" style={{ gridColumn: 'span 2' }}>
              <label className="user-edit-label">Cập nhật lần cuối</label>
              <div className="user-edit-timestamp-text">{userData.updatedAtFull || userData.updatedAt}</div>
            </div>
          </div>
        </div>

        {/* Sub-section 2: Security & Password Change (340px) */}
        <div className="user-edit-security-section">
          {/* Header phân đoạn bảo mật */}
          <div className="user-edit-sub-header">
            <div className="user-edit-sub-header__left">
              <span className="user-edit-sub-header__symbol">
                <svg width="15" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
              </span>
              <h3 className="user-edit-sub-header__title">Bảo mật & Đổi mật khẩu</h3>
            </div>
          </div>

          {/* Grid mật khẩu */}
          <div className="user-edit-password-grid">
            {/* Mật khẩu mới */}
            <div className="user-edit-field">
              <label className="user-edit-label">Mật khẩu mới</label>
              <div className="user-edit-password-input-wrap">
                <input
                  type={showNewPassword ? 'text' : 'password'}
                  className={`user-edit-password-input ${fieldErrors.newPassword ? 'invalid' : ''}`}
                  placeholder="Nhập mật khẩu mới..."
                  value={formData.newPassword}
                  onChange={(e) => updateEditField('newPassword', e.target.value)}
                />
                <button
                  type="button"
                  className="btn-toggle-password-visibility"
                  onClick={() => setShowNewPassword((prev) => !prev)}
                  title={showNewPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                >
                  {showNewPassword ? (
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                  ) : (
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  )}
                </button>
              </div>
              {fieldErrors.newPassword && (
                <span className="user-edit-field-error">{fieldErrors.newPassword}</span>
              )}
            </div>

            {/* Xác nhận mật khẩu mới */}
            <div className="user-edit-field">
              <label className="user-edit-label">Xác nhận mật khẩu mới</label>
              <div className="user-edit-password-input-wrap">
                <input
                  type={showConfirmPassword ? 'text' : 'password'}
                  className={`user-edit-password-input ${fieldErrors.confirmPassword ? 'invalid' : ''}`}
                  placeholder="Nhập lại mật khẩu mới..."
                  value={formData.confirmPassword}
                  onChange={(e) => updateEditField('confirmPassword', e.target.value)}
                />
                <button
                  type="button"
                  className="btn-toggle-password-visibility"
                  onClick={() => setShowConfirmPassword((prev) => !prev)}
                  title={showConfirmPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                >
                  {showConfirmPassword ? (
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                  ) : (
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  )}
                </button>
              </div>
              {fieldErrors.confirmPassword && (
                <span className="user-edit-field-error">{fieldErrors.confirmPassword}</span>
              )}
            </div>
          </div>

          {/* Security Policy Notice Note */}
          <div className="user-edit-security-notice">
            <span className="user-edit-security-notice__icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12" y2="12" />
                <line x1="12" y1="8" x2="12.01" y2="8" />
              </svg>
            </span>
            <p className="user-edit-security-notice__text">
              Mật khẩu phải chứa ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường và chữ số để đảm bảo tính bảo mật.
            </p>
          </div>
        </div>

        {/* Form Action Footer Buttons (86px) */}
        <div className="user-edit-footer">
          <button
            type="button"
            className="btn-user-edit-cancel"
            onClick={() => navigate(`/admin/users/${userData.id}`)}
          >
            Hủy
          </button>
          <button
            type="submit"
            className="btn-user-edit-save"
            disabled={isSubmitting}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <polyline points="20 6 9 17 4 12" />
            </svg>
            <span>{isSubmitting ? 'Đang lưu...' : 'Lưu thay đổi'}</span>
          </button>
        </div>
      </form>

      {/* Modal xác nhận xóa người dùng */}
      {showDeleteModal && (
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
            <h3 style={{ margin: '0 0 12px', fontSize: '18px', color: '#BA1A1A' }}>
              Xác nhận xóa tài khoản?
            </h3>
            <p style={{ margin: '0 0 20px', fontSize: '14px', color: '#475569', lineHeight: 1.5 }}>
              Hành động này sẽ xóa hoàn toàn tài khoản <strong>{userData.name}</strong> ({userData.id}) khỏi hệ thống và không thể khôi phục.
            </p>
            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
              <button
                type="button"
                onClick={() => setShowDeleteModal(false)}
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
                Xác nhận xóa
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

