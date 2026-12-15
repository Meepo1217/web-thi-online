import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import {
  getStoredToken,
  setStoredToken,
  studentAuthApi,
} from '../services/apiClient';
import { authService } from '../services/authService';

const AuthContext = createContext(null);

const STORAGE_KEY = 'eduquiz_auth_user';

function buildInitials(name) {
  if (!name || typeof name !== 'string') {
    return 'SV';
  }

  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 1) {
    return parts[0].slice(0, 2).toUpperCase();
  }

  return `${parts[parts.length - 2][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

function normalizeStudentUser(apiUser) {
  return {
    ...apiUser,
    role: apiUser?.role || 'student',
    mssv: apiUser?.student_code || apiUser?.mssv || '',
    initials: apiUser?.initials || buildInitials(apiUser?.name),
  };
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      const stored = localStorage.getItem(STORAGE_KEY);
      return stored ? JSON.parse(stored) : null;
    } catch (e) {
      console.error('Không thể đọc dữ liệu đăng nhập từ localStorage:', e);
      return null;
    }
  });

  const [token, setToken] = useState(() => getStoredToken());

  const persistSession = useCallback((nextUser, nextToken) => {
    setUser(nextUser);
    if (nextToken !== undefined) {
      setToken(nextToken || null);
      setStoredToken(nextToken || null);
    }

    try {
      if (nextUser) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(nextUser));
      } else {
        localStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {
      console.error('Lỗi khi lưu thông tin người dùng vào localStorage:', e);
    }
  }, []);

  useEffect(() => {
    const initialToken = getStoredToken();
    if (!initialToken) {
      return undefined;
    }

    let initialRole;
    try {
      const stored = localStorage.getItem(STORAGE_KEY);
      initialRole = stored ? JSON.parse(stored)?.role : null;
    } catch {
      initialRole = null;
    }

    if (initialRole !== 'student') {
      return undefined;
    }

    let isCancelled = false;
    const syncTimer = window.setTimeout(() => {
      if (isCancelled) {
        return;
      }

      studentAuthApi
        .me()
        .then((res) => {
          if (isCancelled || !res?.data?.user) {
            return;
          }
          const syncedUser = normalizeStudentUser(res.data.user);
          persistSession(syncedUser, initialToken);
        })
        .catch((err) => {
          if (!isCancelled && (err?.status === 401 || err?.status === 403)) {
            persistSession(null, null);
          }
        });
    }, 250);

    return () => {
      isCancelled = true;
      window.clearTimeout(syncTimer);
    };
  }, [persistSession]);

  /**
   * Đăng ký tài khoản sinh viên mới qua Laravel API và lưu phiên đăng nhập
   */
  const registerStudent = async ({
    name,
    email,
    studentCode,
    password,
    passwordConfirmation,
  }) => {
    const res = await studentAuthApi.register({
      name,
      email,
      studentCode,
      password,
      passwordConfirmation,
    });

    const normalizedUser = normalizeStudentUser(res.data.user);
    persistSession(normalizedUser, res.data.token);
    return normalizedUser;
  };

  /**
   * Đăng nhập sinh viên qua Laravel API và lưu phiên đăng nhập
   */
  const loginStudent = async ({ identifier, password }) => {
    const res = await studentAuthApi.login({ identifier, password });

    const normalizedUser = normalizeStudentUser(res.data.user);
    persistSession(normalizedUser, res.data.token);
    return normalizedUser;
  };

  /**
   * Đăng nhập người dùng theo vai trò
   * @param {'admin' | 'teacher' | 'student'} role - Vai trò của người dùng
   * @param {Object} customData - Thông tin bổ sung
   */
  const login = (role = 'student', customData = {}) => {
    let authUser = null;

    if (role === 'admin') {
      authUser = {
        role: 'admin',
        name: customData.name || 'Quản trị viên',
        email: customData.email || 'admin@huce.edu.vn',
        title: 'Quản trị viên hệ thống',
        department: 'Ban CNTT & Khảo thí',
        initials: 'AD',
        ...customData,
      };
    } else if (role === 'teacher') {
      authUser = {
        role: 'teacher',
        name: customData.name || 'ThS. Nguyễn Văn A',
        email: customData.email || 'teacher@hubt.edu.vn',
        title: 'Giảng viên',
        department: 'Tổ Toán - Khoa CNTT',
        initials: 'VA',
        ...customData,
      };
    } else {
      authUser = {
        role: 'student',
        name: customData.name || 'Nguyễn Văn An',
        email: customData.email || 'sv21020015@eduquiz.vn',
        mssv: customData.mssv || 'SV21020015',
        class: '12A1',
        title: 'Học sinh • Lớp 12A1',
        initials: 'NA',
        ...customData,
      };
    }

    const nextToken = customData.token !== undefined ? customData.token : getStoredToken();
    persistSession(authUser, nextToken);
    return authUser;
  };

  /**
   * Đăng xuất khỏi hệ thống
   */
  const logout = () => {
    const activeToken = getStoredToken();
    if (activeToken) {
      if (user?.role === 'student') {
        studentAuthApi.logout().catch(() => {});
      } else {
        authService.logout().catch(() => {});
      }
    }
    persistSession(null, null);
  };

  /**
   * Cập nhật thông tin người dùng trong phiên đăng nhập
   * @param {Object} updatedFields - Các trường cần cập nhật
   */
  const updateUser = useCallback((updatedFields) => {
    setUser((prev) => {
      const merged = { ...(prev || {}), ...updatedFields };
      const nextName = updatedFields?.name ?? merged.name;
      const updated = {
        ...merged,
        mssv: updatedFields?.student_code ?? merged.student_code ?? merged.mssv ?? '',
        initials:
          updatedFields?.initials ||
          (updatedFields?.name ? buildInitials(nextName) : merged.initials || buildInitials(nextName)),
      };
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(updated));
      } catch (e) {
        console.error('Lỗi khi cập nhật thông tin người dùng vào localStorage:', e);
      }
      return updated;
    });
  }, []);

  /**
   * Chuyển đổi nhanh vai trò (phục vụ mục đích kiểm thử / demo đồ án)
   */
  const switchRole = (newRole) => {
    return login(newRole);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isAuthenticated: !!user,
        role: user?.role || null,
        registerStudent,
        loginStudent,
        login,
        logout,
        switchRole,
        updateUser,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth phải được sử dụng bên trong AuthProvider');
  }
  return context;
}
