import { useState, useRef } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { userService } from '../../../services/userService';
import { extractApiErrorMessage } from '../../../services/apiClient';
import './admin-user-create.css';

export default function AdminUserCreate() {
  const navigate = useNavigate();
  const fileInputRef = useRef(null);

  // State các trường thông tin
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    role: 'Thí sinh',
    gender: 'Nam',
    password: '',
    confirmPassword: '',
  });

  const [avatarPreview, setAvatarPreview] = useState(null);
  const [avatarFile, setAvatarFile] = useState(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [toastMessage, setToastMessage] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});

  const validateField = (field, value) => {
    const text = typeof value === 'string' ? value.trim() : '';

    if (field === 'name') {
      return text ? '' : 'Vui lòng nhập họ và tên.';
    }
    if (field === 'email') {
      if (!text) return 'Vui lòng nhập địa chỉ Email.';
      return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text)
        ? ''
        : 'Địa chỉ Email không hợp lệ.';
    }
    if (field === 'phone') {
      if (!text) return '';
      return /^0\d{9,10}$/.test(text.replace(/\s/g, ''))
        ? ''
        : 'Số điện thoại phải gồm 10-11 chữ số và bắt đầu bằng 0.';
    }
    if (field === 'password') {
      if (!value) return 'Vui lòng nhập mật khẩu.';
      if (value.length < 8) return 'Mật khẩu phải có ít nhất 8 ký tự.';
      if (!/[A-Z]/.test(value) || !/[a-z]/.test(value) || !/\d/.test(value)) {
        return 'Mật khẩu phải có chữ hoa, chữ thường và chữ số.';
      }
      return '';
    }
    if (field === 'confirmPassword') {
      if (!value) return 'Vui lòng xác nhận mật khẩu.';
      return value === formData.password ? '' : 'Mật khẩu xác nhận không khớp.';
    }
    return '';
  };

  const updateField = (field, value) => {
    setFormData((current) => ({ ...current, [field]: value }));
    if (Object.prototype.hasOwnProperty.call(fieldErrors, field)) {
      setFieldErrors((current) => ({ ...current, [field]: validateField(field, value) }));
    }
    if (field === 'password' && Object.prototype.hasOwnProperty.call(fieldErrors, 'confirmPassword')) {
      setFieldErrors((current) => ({
        ...current,
        confirmPassword: value === formData.confirmPassword ? '' : 'Mật khẩu xác nhận không khớp.',
      }));
    }
  };

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => {
      setToastMessage(null);
    }, 3200);
  };

  // Xử lý chọn ảnh đại diện
  const handleAvatarChange = (e) => {
    const file = e.target.files?.[0];
    if (file) {
      if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) {
        showToast('Ảnh đại diện chỉ hỗ trợ PNG, JPG hoặc WEBP!');
        e.target.value = '';
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        showToast('Kích thước ảnh tối đa là 2MB!');
        e.target.value = '';
        return;
      }
      setAvatarFile(file);
      const reader = new FileReader();
      reader.onload = () => {
        setAvatarPreview(reader.result);
      };
      reader.readAsDataURL(file);
    }
  };

  // Xử lý submit form tạo tài khoản
  const handleSubmit = async (e) => {
    e.preventDefault();
    if (isSubmitting) {
      return;
    }

    const fields = ['name', 'email', 'phone', 'password', 'confirmPassword'];
    const nextErrors = {};
    fields.forEach((field) => {
      const error = validateField(field, formData[field]);
      if (error) nextErrors[field] = error;
    });
    setFieldErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) {
      return;
    }

    setIsSubmitting(true);
    try {
      const createdUser = await userService.createUser(formData, avatarFile);
      const displayName = createdUser?.name || createdUser?.fullname || formData.name;
      const userIdLabel = createdUser?.id != null ? ` (#${createdUser.id})` : '';
      showToast(`Đã tạo tài khoản "${displayName}"${userIdLabel} thành công!`);
      setTimeout(() => {
        navigate('/admin/users');
      }, 900);
    } catch (error) {
      const apiErrors = error?.response?.data?.errors;
      if (apiErrors && typeof apiErrors === 'object') {
        const mappedErrors = {};
        const fieldMap = {
          name: 'name',
          email: 'email',
          phone: 'phone',
          password: 'password',
          password_confirmation: 'confirmPassword',
        };
        Object.entries(apiErrors).forEach(([field, messages]) => {
          const target = fieldMap[field];
          if (target) mappedErrors[target] = Array.isArray(messages) ? messages[0] : messages;
        });
        setFieldErrors((current) => ({ ...current, ...mappedErrors }));
      }
      showToast(extractApiErrorMessage(error, 'Không thể tạo tài khoản.'));
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="admin-user-create-container">
      {/* Toast thông báo */}
      {toastMessage && (
        <div className="user-create-toast">
          {toastMessage}
        </div>
      )}

      {/* 1. Header Trang & Breadcrumb */}
      <div className="user-create-header">
        <Link to="/admin/users" className="user-create-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
            <line x1="19" y1="12" x2="5" y2="12" />
            <polyline points="12 19 5 12 12 5" />
          </svg>
          <span>Quay lại Quản lý tài khoản</span>
        </Link>
        <h1 className="user-create-title">Tạo tài khoản</h1>
      </div>

      {/* 2. Main Card: Form Container (896x914px) */}
      <form onSubmit={handleSubmit} className="user-create-card" noValidate>
        {/* Sub-section 1: Personal Information (485px) */}
        <div className="user-create-sub-section">
          {/* Header phân đoạn & Avatar Upload */}
          <div className="user-create-sub-header">
            <div className="user-create-sub-header__title-row">
              <span className="user-create-sub-header__symbol">
                <svg width="12" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                  <circle cx="12" cy="7" r="4" />
                </svg>
              </span>
              <h3 className="user-create-sub-header__title">Thông tin tài khoản</h3>
            </div>

            {/* Cụm tải lên Avatar 171x80px */}
            <div className="user-create-avatar-row">
              <div className="user-create-avatar-preview">
                {avatarPreview ? (
                  <img
                    src={avatarPreview}
                    alt="Avatar preview"
                    className="user-create-avatar-img"
                  />
                ) : (
                  <div className="user-create-avatar-placeholder">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#787878" strokeWidth="1.5">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                      <circle cx="12" cy="7" r="4" />
                    </svg>
                  </div>
                )}
              </div>

              {/* Nút Choose file */}
              <div>
                <input
                  type="file"
                  ref={fileInputRef}
                  onChange={handleAvatarChange}
                  accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                  style={{ display: 'none' }}
                />
                <button
                  type="button"
                  className="btn-choose-file"
                  onClick={() => fileInputRef.current?.click()}
                >
                  Choose file
                </button>
              </div>
            </div>
          </div>

          {/* Grid trường thông tin 2 cột */}
          <div className="user-create-form-grid">
            {/* 1. Họ và tên */}
            <div className="user-create-field">
              <label className="user-create-label">Họ và tên</label>
              <input
                type="text"
                placeholder="Nhập họ và tên"
                value={formData.name}
                onChange={(e) => updateField('name', e.target.value)}
                className={`user-create-input ${fieldErrors.name ? 'invalid' : ''}`}
              />
              {fieldErrors.name && <span className="user-create-field-error">{fieldErrors.name}</span>}
            </div>

            {/* 2. Địa chỉ Email */}
            <div className="user-create-field">
              <label className="user-create-label">Địa chỉ Email</label>
              <input
                type="email"
                placeholder="Nhập Email"
                value={formData.email}
                onChange={(e) => updateField('email', e.target.value)}
                className={`user-create-input ${fieldErrors.email ? 'invalid' : ''}`}
              />
              {fieldErrors.email && <span className="user-create-field-error">{fieldErrors.email}</span>}
            </div>

            {/* 3. Số điện thoại */}
            <div className="user-create-field">
              <label className="user-create-label">Số điện thoại</label>
              <input
                type="tel"
                placeholder="Nhập số điện thoại"
                value={formData.phone}
                onChange={(e) => updateField('phone', e.target.value)}
                className={`user-create-input ${fieldErrors.phone ? 'invalid' : ''}`}
              />
              {fieldErrors.phone && <span className="user-create-field-error">{fieldErrors.phone}</span>}
            </div>

            {/* 4. Vai trò */}
            <div className="user-create-field">
              <label className="user-create-label">Vai trò</label>
              <select
                className="user-create-select"
                value={formData.role}
                onChange={(e) => setFormData({ ...formData, role: e.target.value })}
              >
                <option value="Thí sinh">Thí sinh</option>
                <option value="Sinh viên">Sinh viên</option>
                <option value="Giảng viên">Giảng viên</option>
                <option value="Quản trị viên">Quản trị viên</option>
              </select>
            </div>

            {/* 5. Giới tính (3 Radio options) */}
            <div className="user-create-field">
              <label className="user-create-label">Giới tính</label>
              <div className="user-create-radio-group">
                {['Nam', 'Nữ', 'Khác'].map((opt) => (
                  <label key={opt} className="user-create-radio-label">
                    <input
                      type="radio"
                      name="gender"
                      value={opt}
                      checked={formData.gender === opt}
                      onChange={(e) => setFormData({ ...formData, gender: e.target.value })}
                      className="user-create-radio-input"
                    />
                    <span>{opt}</span>
                  </label>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Sub-section 2: Security & Password (340px) */}
        <div className="user-create-security-section">
          {/* Header phân đoạn Mật khẩu */}
          <div className="user-create-security-header">
            <span className="user-create-security-header__symbol">
              <svg width="15" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
            </span>
            <h3 className="user-create-security-header__title">Mật khẩu</h3>
          </div>

          {/* Grid 2 cột mật khẩu */}
          <div className="user-create-password-grid">
            {/* Mật khẩu mới */}
            <div className="user-create-field">
              <label className="user-create-label">Mật khẩu</label>
              <div className="user-create-password-input-wrap">
                <input
                  type={showPassword ? 'text' : 'password'}
                  className={`user-create-password-input ${fieldErrors.password ? 'invalid' : ''}`}
                  placeholder="Nhập mật khẩu mới..."
                  value={formData.password}
                  onChange={(e) => updateField('password', e.target.value)}
                />
                <button
                  type="button"
                  className="btn-toggle-password"
                  onClick={() => setShowPassword((prev) => !prev)}
                  title={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                >
                  {showPassword ? (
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
              {fieldErrors.password && <span className="user-create-field-error">{fieldErrors.password}</span>}
            </div>

            {/* Xác nhận mật khẩu */}
            <div className="user-create-field">
              <label className="user-create-label">Xác nhận mật khẩu</label>
              <div className="user-create-password-input-wrap">
                <input
                  type={showConfirmPassword ? 'text' : 'password'}
                  className={`user-create-password-input ${fieldErrors.confirmPassword ? 'invalid' : ''}`}
                  placeholder="Nhập lại mật khẩu mới..."
                  value={formData.confirmPassword}
                  onChange={(e) => updateField('confirmPassword', e.target.value)}
                />
                <button
                  type="button"
                  className="btn-toggle-password"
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
                <span className="user-create-field-error">{fieldErrors.confirmPassword}</span>
              )}
            </div>
          </div>

          {/* Security Policy Notice Note */}
          <div className="user-create-security-notice">
            <span className="user-create-security-notice__icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="16" x2="12" y2="12" />
                <line x1="12" y1="8" x2="12.01" y2="8" />
              </svg>
            </span>
            <p className="user-create-security-notice__text">
              Mật khẩu phải chứa ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường và chữ số để đảm bảo tính bảo mật.
            </p>
          </div>
        </div>

        {/* Form Action Footer Buttons (87px) */}
        <div className="user-create-footer">
          <button
            type="button"
            className="btn-user-create-cancel"
            onClick={() => navigate('/admin/users')}
          >
            Hủy
          </button>
          <button
            type="submit"
            className="btn-user-create-submit"
            disabled={isSubmitting}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>{isSubmitting ? 'Đang tạo...' : 'Tạo tài khoản'}</span>
          </button>
        </div>
      </form>
    </div>
  );
}

