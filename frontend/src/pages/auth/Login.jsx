import { useState } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { authService } from '../../services/authService';
import { getApiErrorMessage } from '../../services/apiClient';
import './auth.css';

/**
 * Login - Trang Đăng nhập chung cho cả Sinh viên, Giảng viên và Quản trị viên
 * Chuẩn Figma pixel-perfect với thẻ Card trung tâm 500px, bộ lọc vai trò, SSO và bảo mật học thuật
 */
export default function Login() {
  const navigate = useNavigate();
  const { login } = useAuth();

  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(true);

  const [isLoading, setIsLoading] = useState(false);
  const [alertInfo, setAlertInfo] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (!identifier.trim() || !password.trim()) {
      setAlertInfo({
        type: 'error',
        message: 'Vui lòng nhập đầy đủ thông tin tài khoản và mật khẩu.'
      });
      return;
    }

    setIsLoading(true);
    setAlertInfo(null);

    try {
      const response = await authService.login(identifier.trim(), password);
      const apiUser = response?.data?.user;
      const activeRole = apiUser?.role;

      if (login) {
        login(activeRole, {
          id: apiUser?.id,
          email: apiUser?.email || identifier.trim(),
          name: apiUser?.name,
          phone: apiUser?.phone,
          gender: apiUser?.gender,
          avatar: apiUser?.avatar,
          mssv: apiUser?.student_code,
          token: response?.data?.token,
        });
      }

      setAlertInfo({
        type: 'success',
        message: `Đăng nhập thành công với vai trò ${
          activeRole === 'admin'
            ? 'Quản trị viên'
            : activeRole === 'teacher'
            ? 'Giảng viên'
            : 'Học sinh/Sinh viên'
        }! Đang chuyển hướng...`
      });

      setTimeout(() => {
        if (activeRole === 'admin') {
          navigate('/admin/dashboard');
        } else if (activeRole === 'teacher') {
          navigate('/teacher/dashboard');
        } else {
          navigate('/student');
        }
      }, 400);
    } catch (error) {
      setAlertInfo({
        type: 'error',
        message: getApiErrorMessage(error, 'Email hoặc mật khẩu không chính xác.')
      });
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="auth-wrapper">
      <div className="auth-container">
        {/* Subtle ambient decorative glow backdrop chuẩn Figma */}
        <div className="auth-glow-top-left" />
        <div className="auth-glow-bottom-right" />

        {/* Thẻ Card trung tâm */}
        <div className="auth-card">
          <div className="auth-card-body">

            {/* 1. Header: Brand Logo & Chip Học thuật */}
            <div className="auth-brand-row">
              <Link to="/" className="auth-brand-left" title="Trang chủ HUCE EXAM">
                <div className="auth-brand-emblem-box">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" />
                  </svg>
                </div>
                <div className="auth-brand-info">
                  <h2 className="auth-brand-title">HUCEEXAM</h2>
                  <span className="auth-brand-subtitle">Cổng đăng nhập chung</span>
                </div>
              </Link>

              <div className="auth-badge-pill">
                <span className="auth-badge-dot" />
                <span className="auth-badge-label">Tài khoản hệ thống</span>
              </div>
            </div>

            {/* 2. Tiêu đề chào mừng */}
            <div className="auth-header-section">
              <h1 className="auth-heading">Đăng nhập tài khoản</h1>
              <p className="auth-subtext">
                Hệ thống Khảo thí & Thi trắc nghiệm trực tuyến tập trung
              </p>
            </div>

            {/* Alert thông báo phản hồi */}
            {alertInfo && (
              <div
                style={{
                  padding: '10px 14px',
                  borderRadius: '6px',
                  fontSize: '13px',
                  lineHeight: '18px',
                  background: alertInfo.type === 'error' ? '#FEE2E2' : '#DCFCE7',
                  color: alertInfo.type === 'error' ? '#991B1B' : '#166534',
                  border: `1px solid ${alertInfo.type === 'error' ? '#FCA5A5' : '#86EFAC'}`,
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px'
                }}
              >
                <span>{alertInfo.type === 'error' ? '⚠️' : '✅'}</span>
                <span>{alertInfo.message}</span>
              </div>
            )}

            {/* 4. Form Đăng nhập */}
            <form className="auth-form" onSubmit={handleSubmit}>
              {/* Input Identifier */}
              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="login-identifier" className="auth-form-label">
                    Email
                  </label>
                  <span className="auth-form-tag">Bắt buộc</span>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                      <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                  </span>
                  <input
                    id="login-identifier"
                    type="text"
                    className="auth-input-field"
                    value={identifier}
                    onChange={(e) => setIdentifier(e.target.value)}
                    placeholder="Nhập email..."
                    autoComplete="username"
                    required
                  />
                </div>
              </div>

              {/* Input Password */}
              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="login-password" className="auth-form-label">
                    Mật khẩu
                  </label>
                  <Link to="/forgot-password" className="auth-forgot-link">
                    Quên mật khẩu?
                  </Link>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                      <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                  </span>
                  <input
                    id="login-password"
                    type={showPassword ? 'text' : 'password'}
                    className="auth-input-field"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Nhập mật khẩu..."
                    autoComplete="current-password"
                    required
                  />
                  <button
                    type="button"
                    className="auth-btn-toggle-password"
                    onClick={() => setShowPassword(!showPassword)}
                    title={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                    tabIndex="-1"
                  >
                    {showPassword ? (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                      </svg>
                    ) : (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    )}
                  </button>
                </div>
              </div>

              {/* Checkbox Remember Me */}
              <div className="auth-utilities-row">
                <label className="auth-remember-label">
                  <input
                    type="checkbox"
                    className="auth-remember-checkbox"
                    checked={rememberMe}
                    onChange={(e) => setRememberMe(e.target.checked)}
                  />
                  <span className="auth-remember-text">Ghi nhớ đăng nhập trên thiết bị này</span>
                </label>
              </div>

              {/* Submit Button */}
              <button
                type="submit"
                className="btn-auth-submit"
                disabled={isLoading}
              >
                {isLoading ? (
                  <span>Đang xử lý đăng nhập...</span>
                ) : (
                  <>
                    <span>Đăng nhập</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                      <line x1="5" y1="12" x2="19" y2="12"></line>
                      <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                  </>
                )}
              </button>
            </form>

          </div>

          {/* 7. Footer chuyển sang Đăng ký */}
          <div className="auth-footer-strip">
            <span>Chưa có tài khoản?</span>
            <Link to="/register" className="auth-footer-link">
              <span>Đăng ký ngay</span>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
              </svg>
            </Link>
          </div>
        </div>

        {/* 8. Chân trang Bảo đảm bảo mật học thuật */}
        <div className="auth-trust-footer">
          <div className="auth-trust-badges">
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
              <span>Bảo mật SSL 256-bit</span>
            </div>
            <span className="auth-trust-dot">•</span>
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
              <span>Chuẩn khảo thí Bộ GD&ĐT</span>
            </div>
            <span className="auth-trust-dot">•</span>
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <span>Xác thực danh tính học thuật</span>
            </div>
          </div>
          <div className="auth-copyright">
            © 2026 HUCE EXAM Academic Examination Platform • All Rights Reserved
          </div>
        </div>
      </div>
    </div>
  );
}
