import React, { useState, useEffect, useRef } from 'react';
import {
  IconCamera,
  IconSave,
} from '../../../components/ui/icons';

const AVATAR_COLORS = [
  '#0051D5',
  '#2563EB',
  '#0D9488',
  '#059669',
  '#7C3AED',
  '#EA580C',
  '#BE185D',
  '#334155',
];

/**
 * TabProfile - Quản lý hồ sơ giảng viên (đồng bộ đúng các trường trong bảng users)
 */
export default function TabProfile({
  profileData,
  onSave,
  onReset,
}) {
  const [formData, setFormData] = useState({ ...profileData });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const fileInputRef = useRef(null);

  useEffect(() => {
    setFormData({ ...profileData });
  }, [profileData]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
  };

  const handleColorSelect = (color) => {
    setFormData((prev) => ({
      ...prev,
      avatarColor: color,
      avatarImg: '',
    }));
  };

  const handleFileChange = (e) => {
    const file = e.target.files?.[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = () => {
        setFormData((prev) => ({
          ...prev,
          avatarImg: reader.result,
        }));
      };
      reader.readAsDataURL(file);
    }
  };

  const handleRemovePhoto = () => {
    setFormData((prev) => ({
      ...prev,
      avatarImg: '',
    }));
    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    try {
      await onSave(formData);
    } finally {
      setIsSubmitting(false);
    }
  };

  const getInitials = (name) => {
    if (!name) return 'GV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  return (
    <form onSubmit={handleSubmit}>
      <div className="ts-card">
        <div className="ts-card-header">
          <div className="ts-card-title-group">
            <h3 className="ts-card-title">Hồ sơ cá nhân & Thông tin giảng viên</h3>
            <p className="ts-card-subtitle">
              Cập nhật thông tin tài khoản đồng bộ trực tiếp với cơ sở dữ liệu
            </p>
          </div>
        </div>

        {/* Khối chỉnh sửa Avatar */}
        <div className="ts-avatar-banner">
          <div
            className="ts-avatar-preview-box"
            style={{
              background: formData.avatarColor || '#0051D5',
            }}
          >
            {formData.avatarImg ? (
              <img
                src={formData.avatarImg}
                alt="Avatar giảng viên"
                className="ts-avatar-img"
              />
            ) : (
              <span>{getInitials(formData.name)}</span>
            )}
          </div>

          <div className="ts-avatar-actions">
            <div className="ts-avatar-btns">
              <input
                type="file"
                ref={fileInputRef}
                style={{ display: 'none' }}
                accept="image/png, image/jpeg, image/jpg, image/webp"
                onChange={handleFileChange}
              />
              <button
                type="button"
                className="ts-btn-upload"
                onClick={() => fileInputRef.current?.click()}
              >
                <IconCamera width={14} height={14} color="#FFFFFF" />
                <span>Tải ảnh đại diện</span>
              </button>

              {formData.avatarImg && (
                <button
                  type="button"
                  className="ts-btn-remove-avatar"
                  onClick={handleRemovePhoto}
                >
                  Gỡ ảnh
                </button>
              )}
            </div>

            <div className="ts-avatar-hint">
              Chọn ảnh từ máy hoặc chọn màu nền nhận diện:
            </div>

            <div className="ts-color-swatches">
              {AVATAR_COLORS.map((color) => (
                <button
                  key={color}
                  type="button"
                  className={`ts-color-dot ${formData.avatarColor === color && !formData.avatarImg ? 'active' : ''}`}
                  style={{ background: color }}
                  onClick={() => handleColorSelect(color)}
                  title={`Chọn mã màu: ${color}`}
                />
              ))}
            </div>
          </div>
        </div>

        {/* Lưới các trường khớp 100% bảng users */}
        <div className="ts-form-grid">
          {/* Họ và tên */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Họ và tên *</span>
            </label>
            <input
              type="text"
              name="name"
              required
              value={formData.name || ''}
              onChange={handleChange}
              className="ts-form-input"
              placeholder="Nhập họ và tên giảng viên"
            />
          </div>

          {/* Mã tài khoản */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Mã tài khoản</span>
              <span className="ts-form-label-tag">Cố định</span>
            </label>
            <input
              type="text"
              name="teacherId"
              readOnly
              value={formData.teacherId || ''}
              className="ts-form-input font-mono"
            />
          </div>

          {/* Email đăng nhập */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Email đăng nhập</span>
              <span className="ts-form-label-tag">Chính thức</span>
            </label>
            <input
              type="email"
              name="email"
              readOnly
              value={formData.email || ''}
              className="ts-form-input"
            />
          </div>

          {/* Số điện thoại */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Số điện thoại liên hệ</span>
            </label>
            <input
              type="tel"
              name="phone"
              value={formData.phone || ''}
              onChange={handleChange}
              className="ts-form-input"
              placeholder="Nhập số điện thoại liên hệ"
            />
          </div>

          {/* Giới tính */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Giới tính</span>
            </label>
            <select
              name="gender"
              value={formData.gender || 'Nam'}
              onChange={handleChange}
              className="ts-form-select"
            >
              <option value="Nam">Nam</option>
              <option value="Nữ">Nữ</option>
              <option value="Khác">Khác</option>
            </select>
          </div>

          {/* Vai trò & Ngày tham gia */}
          <div className="ts-form-group">
            <label className="ts-form-label">
              <span>Vai trò hệ thống</span>
            </label>
            <input
              type="text"
              readOnly
              value={formData.roleLabel || 'Giảng viên'}
              className="ts-form-input"
            />
          </div>
        </div>

        {/* Nút hành động chân trang */}
        <div className="ts-card-footer">
          <button
            type="button"
            className="ts-btn-secondary"
            onClick={() => {
              setFormData({ ...profileData });
              if (onReset) onReset();
            }}
          >
            Hủy thay đổi
          </button>

          <button
            type="submit"
            className="ts-btn-primary"
            disabled={isSubmitting}
          >
            <IconSave width={14} height={14} color="#FFFFFF" />
            <span>{isSubmitting ? 'Đang lưu...' : 'Lưu thông tin hồ sơ'}</span>
          </button>
        </div>
      </div>
    </form>
  );
}
