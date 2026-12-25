import { useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import './auth.css';

export default function Register() {
  const navigate = useNavigate();
  const { registerStudent } = useAuth();
  const [fullName, setFullName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [alertInfo, setAlertInfo] = useState(null);

  const passwordStrength = useMemo(() => {
    if (!password) return 0;
    let score = 0;
    if (password.length >= 8) score += 1;
    if (/[0-9]/.test(password)) score += 1;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score += 1;
    if (/[^A-Za-z0-9]/.test(password)) score += 1;
    return score;
  }, [password]);

  const handleSubmit = async (event) => {
    event.preventDefault();
    if (!fullName.trim() || !email.trim() || !password || !confirmPassword) {
      setAlertInfo({ type: 'error', message: 'Vui lòng điền đầy đủ các trường bắt buộc.' });
      return;
    }
    if (password.length < 8) {
      setAlertInfo({ type: 'error', message: 'Mật khẩu phải có ít nhất 8 ký tự.' });
      return;
    }
    if (password !== confirmPassword) {
      setAlertInfo({ type: 'error', message: 'Mật khẩu xác nhận không khớp.' });
      return;
    }

    setIsLoading(true);
    setAlertInfo(null);
    try {
      await registerStudent({
        name: fullName,
        email,
        password,
        passwordConfirmation: confirmPassword,
      });
      setAlertInfo({ type: 'success', message: 'Đăng ký thành công! Đang chuyển hướng...' });
      setTimeout(() => navigate('/student'), 600);
    } catch (error) {
      setAlertInfo({ type: 'error', message: error?.message || 'Đăng ký thất bại. Vui lòng kiểm tra lại thông tin.' });
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="auth-wrapper">
      <div className="auth-container">
        <div className="auth-glow-top-left" />
        <div className="auth-glow-bottom-right" />
        <div className="auth-card">
          <div className="auth-card-body">
            <div className="auth-brand-row">
              <Link to="/" className="auth-brand-left" title="Trang chủ EduQuiz">
                <div className="auth-brand-emblem-box">
                  <svg width="20" height="17" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" />
                  </svg>
                </div>
                <div className="auth-brand-info">
                  <h2 className="auth-brand-title">EduQuiz</h2>
                  <span className="auth-brand-subtitle">Cổng đăng ký chung</span>
                </div>
              </Link>
              <div className="auth-badge-pill">
                <span className="auth-badge-dot" />
                <span className="auth-badge-label">Tài khoản hệ thống</span>
              </div>
            </div>

            <div className="auth-header-section">
              <h1 className="auth-heading">Tạo tài khoản EduQuiz</h1>
              <p className="auth-subtext">Đăng ký tài khoản để sử dụng hệ thống khảo thí trực tuyến</p>
            </div>

            {alertInfo && (
              <div style={{
                padding: '10px 14px', borderRadius: '6px', fontSize: '13px', lineHeight: '18px',
                background: alertInfo.type === 'error' ? '#FEE2E2' : '#DCFCE7',
                color: alertInfo.type === 'error' ? '#991B1B' : '#166534',
                border: `1px solid ${alertInfo.type === 'error' ? '#FCA5A5' : '#86EFAC'}`,
              }}>
                {alertInfo.message}
              </div>
            )}

            <form className="auth-form" onSubmit={handleSubmit}>
              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="reg-name" className="auth-form-label">Họ và tên</label>
                  <span className="auth-form-tag">Bắt buộc</span>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                      <circle cx="12" cy="7" r="4" />
                    </svg>
                  </span>
                  <input id="reg-name" type="text" className="auth-input-field" placeholder="Nhập họ và tên"
                    value={fullName} onChange={(event) => setFullName(event.target.value)} autoComplete="name" required />
                </div>
              </div>

              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="reg-email" className="auth-form-label">Email</label>
                  <span className="auth-form-tag blue">Bắt buộc</span>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                      <polyline points="22,6 12,13 2,6" />
                    </svg>
                  </span>
                  <input id="reg-email" type="email" className="auth-input-field" placeholder="Nhập địa chỉ email"
                    value={email} onChange={(event) => setEmail(event.target.value)} autoComplete="email" required />
                </div>
              </div>

              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="reg-pass" className="auth-form-label">Mật khẩu</label>
                  <span className="auth-form-tag">
                    {passwordStrength === 0 ? 'Độ mạnh' : passwordStrength === 1 ? 'Yếu' : passwordStrength === 2 ? 'Trung bình' : passwordStrength === 3 ? 'Khá' : 'Rất mạnh'}
                  </span>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                      <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                  </span>
                  <input id="reg-pass" type={showPassword ? 'text' : 'password'} className="auth-input-field"
                    placeholder="Tối thiểu 8 ký tự" value={password} onChange={(event) => setPassword(event.target.value)}
                    autoComplete="new-password" required />
                  <button type="button" className="auth-btn-toggle-password" onClick={() => setShowPassword(!showPassword)}
                    title={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'} aria-label={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}>
                    {showPassword ? (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                        <line x1="1" y1="1" x2="23" y2="23" />
                      </svg>
                    ) : (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                        <circle cx="12" cy="12" r="3" />
                      </svg>
                    )}
                  </button>
                </div>
                <div className="auth-strength-bar-wrap">
                  {[1, 2, 3, 4].map((level) => (
                    <div key={level} className={`auth-strength-segment ${passwordStrength >= level ? 'active-strong' : ''}`} />
                  ))}
                </div>
              </div>

              <div className="auth-form-group">
                <div className="auth-form-label-row">
                  <label htmlFor="reg-confirm" className="auth-form-label">Xác nhận mật khẩu</label>
                </div>
                <div className="auth-input-container">
                  <span className="auth-input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                      <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                  </span>
                  <input id="reg-confirm" type={showConfirmPassword ? 'text' : 'password'} className="auth-input-field"
                    placeholder="Nhập lại mật khẩu" value={confirmPassword}
                    onChange={(event) => setConfirmPassword(event.target.value)} autoComplete="new-password" required />
                  <button type="button" className="auth-btn-toggle-password" onClick={() => setShowConfirmPassword(!showConfirmPassword)}
                    title={showConfirmPassword ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'} aria-label={showConfirmPassword ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'}>
                    {showConfirmPassword ? (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                        <line x1="1" y1="1" x2="23" y2="23" />
                      </svg>
                    ) : (
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                        <circle cx="12" cy="12" r="3" />
                      </svg>
                    )}
                  </button>
                </div>
              </div>

              <button type="submit" className="btn-auth-submit" disabled={isLoading}>
                {isLoading ? (
                  <span>Đang xử lý đăng ký...</span>
                ) : (
                  <>
                    <span>Đăng ký tài khoản</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                      <line x1="5" y1="12" x2="19" y2="12" />
                      <polyline points="12 5 19 12 12 19" />
                    </svg>
                  </>
                )}
              </button>
            </form>
          </div>
          <div className="auth-footer-strip">
            <span>Đã có tài khoản?</span>
            <Link to="/login" className="auth-footer-link">
              <span>Đăng nhập ngay</span>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <line x1="5" y1="12" x2="19" y2="12" />
                <polyline points="12 5 19 12 12 19" />
              </svg>
            </Link>
          </div>
        </div>
        <div className="auth-trust-footer">
          <div className="auth-trust-badges">
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
              </svg>
              <span>Bảo mật SSL 256-bit</span>
            </div>
            <span className="auth-trust-dot">•</span>
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <polyline points="20 6 9 17 4 12" />
              </svg>
              <span>Chuẩn khảo thí Bộ GD&amp;ĐT</span>
            </div>
            <span className="auth-trust-dot">•</span>
            <div className="auth-trust-badge-item">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
              <span>Xác thực danh tính học thuật</span>
            </div>
          </div>
          <div className="auth-copyright">
            © 2026 EduQuiz Academic Examination Platform • All Rights Reserved
          </div>
        </div>
      </div>
    </div>
  );
}
