import { useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { authService } from '../../services/authService';
import { getApiErrorMessage } from '../../services/apiClient';
import './auth.css';

export default function ForgotPassword() {
  const navigate = useNavigate();
  const [step, setStep] = useState(1);
  const [email, setEmail] = useState('');
  const [otp, setOtp] = useState(['', '', '', '', '', '']);
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showPasswordConfirmation, setShowPasswordConfirmation] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [message, setMessage] = useState(null);
  const otpRefs = useRef([]);

  const setError = (error, fallback) => {
    setMessage({ type: 'error', text: getApiErrorMessage(error, fallback) });
  };

  const submitEmail = async (event) => {
    event.preventDefault();
    setIsLoading(true);
    setMessage(null);
    try {
      await authService.forgotPassword(email.trim());
      setStep(2);
      setMessage({ type: 'success', text: 'Nếu email tồn tại, mã OTP đã được gửi.' });
    } catch (error) {
      setError(error, 'Không thể gửi mã xác thực.');
    } finally {
      setIsLoading(false);
    }
  };

  const updateOtp = (index, value) => {
    const digit = value.replace(/\D/g, '').slice(-1);
    setOtp((current) => current.map((item, itemIndex) => (itemIndex === index ? digit : item)));
    if (digit && index < 5) otpRefs.current[index + 1]?.focus();
  };

  const verifyOtp = async (event) => {
    event.preventDefault();
    const code = otp.join('');
    if (code.length !== 6) {
      setMessage({ type: 'error', text: 'Vui lòng nhập đủ 6 chữ số.' });
      return;
    }
    setIsLoading(true);
    setMessage(null);
    try {
      await authService.verifyPasswordResetOtp(email.trim(), code);
      setStep(3);
      setMessage(null);
    } catch (error) {
      setError(error, 'Mã xác thực không hợp lệ.');
    } finally {
      setIsLoading(false);
    }
  };

  const resetPassword = async (event) => {
    event.preventDefault();
    if (password !== passwordConfirmation) {
      setMessage({ type: 'error', text: 'Mật khẩu xác nhận không khớp.' });
      return;
    }
    setIsLoading(true);
    setMessage(null);
    try {
      await authService.resetPassword(email.trim(), otp.join(''), password, passwordConfirmation);
      setMessage({ type: 'success', text: 'Đặt lại mật khẩu thành công. Đang chuyển về đăng nhập...' });
      setTimeout(() => navigate('/login'), 900);
    } catch (error) {
      setError(error, 'Không thể đặt lại mật khẩu.');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="auth-wrapper password-reset-wrapper">
      <main className="password-reset-card">
        <div className="password-reset-progress" aria-label={`Bước ${step} trên 3`}>
          {[1, 2, 3].map((item) => (
            <div className={`password-reset-step ${item <= step ? 'active' : ''}`} key={item}>
              <span>{item}</span>
              {item < 3 && <i />}
            </div>
          ))}
        </div>

        {step === 1 && (
          <>
            <div className="password-reset-heading">
              <h1>Quên mật khẩu?</h1>
              <p>Nhập email tài khoản để nhận mã xác thực đặt lại mật khẩu.</p>
            </div>
            <form className="password-reset-form" onSubmit={submitEmail}>
              <label htmlFor="reset-email">Email *</label>
              <div className="password-reset-input">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                  <rect x="3" y="5" width="18" height="14" rx="2" />
                  <path d="M3 7l9 6 9-6" />
                </svg>
                <input id="reset-email" type="email" value={email} onChange={(event) => setEmail(event.target.value)}
                  placeholder="name@example.com" autoComplete="email" required />
              </div>
              {message && <div className={`password-reset-alert ${message.type}`}>{message.text}</div>}
              <button className="password-reset-primary" type="submit" disabled={isLoading}>
                {isLoading ? 'Đang gửi...' : 'Gửi mã xác thực'}
              </button>
            </form>
          </>
        )}

        {step === 2 && (
          <>
            <div className="password-reset-heading">
              <h1>Xác thực OTP</h1>
              <p>Mã xác thực 6 chữ số đã được gửi tới {email}.</p>
            </div>
            <form className="password-reset-form" onSubmit={verifyOtp}>
              <div className="password-reset-otp">
                {otp.map((digit, index) => (
                  <input key={index} ref={(element) => { otpRefs.current[index] = element; }}
                    value={digit} inputMode="numeric" autoComplete={index === 0 ? 'one-time-code' : 'off'}
                    maxLength={1} onChange={(event) => updateOtp(index, event.target.value)}
                    onKeyDown={(event) => {
                      if (event.key === 'Backspace' && !otp[index] && index > 0) otpRefs.current[index - 1]?.focus();
                    }} />
                ))}
              </div>
              {message && <div className={`password-reset-alert ${message.type}`}>{message.text}</div>}
              <button className="password-reset-primary" type="submit" disabled={isLoading}>
                {isLoading ? 'Đang xác thực...' : 'Xác thực'}
              </button>
              <button className="password-reset-secondary" type="button" onClick={() => setStep(1)}>Gửi lại / đổi email</button>
            </form>
          </>
        )}

        {step === 3 && (
          <>
            <div className="password-reset-heading">
              <h1>Đặt lại mật khẩu</h1>
              <p>Tạo mật khẩu mới có ít nhất 8 ký tự.</p>
            </div>
            <form className="password-reset-form" onSubmit={resetPassword}>
              <label htmlFor="reset-password">Mật khẩu mới *</label>
              <div className="password-reset-input">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="10" rx="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <input id="reset-password" type={showPassword ? 'text' : 'password'} value={password}
                  onChange={(event) => setPassword(event.target.value)} placeholder="Nhập mật khẩu mới"
                  autoComplete="new-password" required />
                <button type="button" className="password-reset-toggle-password"
                  onClick={() => setShowPassword((current) => !current)}
                  title={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'} aria-label={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}>
                  {showPassword ? (
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                  ) : (
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  )}
                </button>
              </div>
              <label htmlFor="reset-password-confirm">Xác nhận mật khẩu mới *</label>
              <div className="password-reset-input">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="10" rx="2" />
                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <input id="reset-password-confirm" type={showPasswordConfirmation ? 'text' : 'password'} value={passwordConfirmation}
                  onChange={(event) => setPasswordConfirmation(event.target.value)} placeholder="Nhập lại mật khẩu"
                  autoComplete="new-password" required />
                <button type="button" className="password-reset-toggle-password"
                  onClick={() => setShowPasswordConfirmation((current) => !current)}
                  title={showPasswordConfirmation ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                  aria-label={showPasswordConfirmation ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}>
                  {showPasswordConfirmation ? (
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                      <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
                      <line x1="1" y1="1" x2="23" y2="23" />
                    </svg>
                  ) : (
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                      <circle cx="12" cy="12" r="3" />
                    </svg>
                  )}
                </button>
              </div>
              {message && <div className={`password-reset-alert ${message.type}`}>{message.text}</div>}
              <button className="password-reset-primary" type="submit" disabled={isLoading}>
                {isLoading ? 'Đang cập nhật...' : 'Đặt lại mật khẩu'}
              </button>
            </form>
          </>
        )}

        <Link className="password-reset-back" to="/login">← Quay lại đăng nhập</Link>
      </main>
    </div>
  );
}
