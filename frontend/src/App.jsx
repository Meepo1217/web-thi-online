import { useState, useEffect } from 'react';
import { BrowserRouter, Routes, Route, Navigate, Link } from 'react-router-dom';
import axios from 'axios';
import { AuthProvider, useAuth } from './context/AuthContext';
import { systemVisitService } from './services/systemVisitService';
import ProtectedRoute from './components/auth/ProtectedRoute';
import TeacherLayout from './components/layout/teacher/TeacherLayout';
import TeacherHome from './pages/teacher/TeacherHome';
import {
  QuestionBankFolders,
  SubjectChapters,
  QuestionList,
  QuestionDetail,
  QuestionEdit,
  QuestionCreate,
  QuestionDeletePage,
} from './pages/teacher/question-bank';
import {
  ExamFolders,
  ExamChapters,
  ExamList,
  ExamDetail,
  ExamEdit,
} from './pages/teacher/exam-management';
import StudentManagement from './pages/teacher/student-management';
import TeacherSettings from './pages/teacher/settings';
import { TeacherSessions, TeacherCreateSessionPage } from './pages/teacher/session-management';
import { TeacherResults } from './pages/teacher/results-management';
import TeacherDashboard from './pages/teacher/TeacherDashboard';
import Login from './pages/auth/Login';
import ForgotPassword from './pages/auth/ForgotPassword';
import Register from './pages/auth/Register';
import VerifyOtp from './pages/auth/VerifyOtp';
import StudentPortal from './pages/student/StudentPortal';
import AdminLayout from './components/layout/admin/AdminLayout';
import AdminDashboard from './pages/admin/dashboard/AdminDashboard';
import UserManagement from './pages/admin/users/UserManagement';
import AdminSubjectManagement from './pages/admin/subjects/AdminSubjectManagement';
import AdminSubjectDetail from './pages/admin/subjects/AdminSubjectDetail';
import AdminSubjectEdit from './pages/admin/subjects/AdminSubjectEdit';
import AdminChapterQuestions from './pages/admin/subjects/AdminChapterQuestions';
import AdminQuestionForm from './pages/admin/subjects/AdminQuestionForm';
import AdminNotificationManagement from './pages/admin/notifications/AdminNotificationManagement';
import AdminNotificationDetail from './pages/admin/notifications/AdminNotificationDetail';
import AdminNotificationEdit from './pages/admin/notifications/AdminNotificationEdit';
import AdminNotificationCreate from './pages/admin/notifications/AdminNotificationCreate';
import AdminUserDetail from './pages/admin/users/AdminUserDetail';
import AdminUserEdit from './pages/admin/users/AdminUserEdit';
import AdminUserCreate from './pages/admin/users/AdminUserCreate';

/**
 * Component kiểm tra kết nối với Laravel Backend
 */
function ConnectionTest() {
  const [data, setData] = useState(null);
  const [error, setError] = useState(null);
  useEffect(() => {
    axios
      .get('http://localhost:8000/api/test-connection')
      .then((response) => {
        setData(response.data);
      })
      .catch((err) => {
        console.error('Lỗi kết nối:', err);
        setError(
          'Không thể kết nối đến Laravel. Hãy kiểm tra xem server Laravel đã bật chưa hoặc có lỗi CORS không.'
        );
      });
  }, []);
  return (
    <div style={{ padding: '32px', fontFamily: "'Inter', sans-serif" }}>
      <h2>Kiểm tra kết nối Frontend (React) và Backend (Laravel)</h2>

      {error && <p style={{ color: 'red', fontWeight: 'bold' }}>{error}</p>}

      {data ? (
        <div
          style={{
            padding: '20px',
            backgroundColor: '#d4edda',
            border: '1px solid #c3e6cb',
            borderRadius: '5px',
            color: '#155724',
            marginTop: '16px',
          }}
        >
          <h3>Trạng thái: {data.status}</h3>
          <p>{data.message}</p>
        </div>
      ) : (
        !error && <p>Đang tải dữ liệu từ Backend Laravel...</p>
      )}

      <div style={{ marginTop: '24px', display: 'flex', gap: '16px' }}>
        <Link
          to="/login"
          style={{
            padding: '8px 16px',
            background: '#0051D5',
            color: '#FFFFFF',
            textDecoration: 'none',
            borderRadius: '6px',
            fontWeight: 600,
          }}
        >
          Trang Đăng nhập (Auth) &rarr;
        </Link>
      </div>
    </div>
  );
}

/**
 * Điều hướng root "/" theo trạng thái xác thực và vai trò:
 * - Chưa đăng nhập -> /login
 * - Quản trị viên -> /admin/dashboard
 * - Giảng viên -> /teacher/dashboard
 * - Học sinh / Sinh viên -> /student
 */
function RootRedirect() {
  const { user, isAuthenticated } = useAuth();

  if (!isAuthenticated) {
    return <Navigate to="/login" replace />;
  }

  if (user?.role === 'admin') {
    return <Navigate to="/admin/dashboard" replace />;
  }

  if (user?.role === 'teacher') {
    return <Navigate to="/teacher/dashboard" replace />;
  }

  return <Navigate to="/student" replace />;
}

function SystemVisitTracker() {
  const { user } = useAuth();

  useEffect(() => {
    const storageKey = 'eduquiz_system_visit_session_id';

    try {
      if (!user) {
        window.sessionStorage.removeItem(storageKey);
        return;
      }

      let sessionId = window.sessionStorage.getItem(storageKey);
      if (!sessionId) {
        sessionId = window.crypto.randomUUID();
        window.sessionStorage.setItem(storageKey, sessionId);
      }

      systemVisitService.recordSession(sessionId).catch((error) => {
        console.error('Không thể ghi nhận lượt truy cập hệ thống:', error);
      });
    } catch (error) {
      console.error('Không thể tạo phiên thống kê lượt truy cập:', error);
    }
  }, [user]);

  return null;
}

/**
 * App - Cấu hình hệ thống Router:
 * 1. Truy cập ban đầu ("/") tự động điều hướng theo trạng thái auth và vai trò.
 * 2. Khi đăng nhập thành công -> tự động hiển thị theo vai trò (admin, teacher, student).
 * 3. Bảo vệ các route với ProtectedRoute theo vai trò.
 */
function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <SystemVisitTracker />
        <Routes>
          {/* 1. Mặc định truy cập đầu tiên ("/") -> chuyển hướng theo auth và role */}
          <Route path="/" element={<RootRedirect />} />

          {/* 2. Tuyến xác thực tài khoản (Auth) */}
          <Route path="/login" element={<Login />} />
          <Route path="/forgot-password" element={<ForgotPassword />} />
          <Route path="/student/login" element={<Login defaultRole="student" />} />
          <Route path="/teacher/login" element={<Login defaultRole="teacher" />} />
          <Route path="/admin/login" element={<Login defaultRole="admin" />} />
          <Route path="/register" element={<Register />} />
          <Route path="/verify-otp" element={<VerifyOtp />} />

          {/* Route kiểm tra kết nối ban đầu */}
          <Route path="/test-connection" element={<ConnectionTest />} />

          {/* 3. Cổng Sinh viên (Student Portal) - Chỉ sinh viên được truy cập */}
          <Route
            path="/student/*"
            element={
              <ProtectedRoute allowedRoles={['student']}>
                <StudentPortal />
              </ProtectedRoute>
            }
          />

          {/* 4. Route xác nhận xóa câu hỏi - Chỉ giảng viên được truy cập */}
          <Route
            path="/teacher/questions/delete/:questionId"
            element={
              <ProtectedRoute allowedRoles={['teacher']}>
                <QuestionDeletePage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/teacher/questions/delete"
            element={
              <ProtectedRoute allowedRoles={['teacher']}>
                <QuestionDeletePage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/admin/questions/delete/:questionId"
            element={
              <ProtectedRoute allowedRoles={['admin']}>
                <QuestionDeletePage />
              </ProtectedRoute>
            }
          />
          <Route
            path="/admin/questions/delete"
            element={
              <ProtectedRoute allowedRoles={['admin']}>
                <QuestionDeletePage />
              </ProtectedRoute>
            }
          />

          {/* 5. Cổng Giảng viên (Teacher Portal) - Chỉ giảng viên được truy cập */}
          <Route
            path="/teacher"
            element={
              <ProtectedRoute allowedRoles={['teacher']}>
                <TeacherLayout />
              </ProtectedRoute>
            }
          >
            <Route index element={<Navigate to="/teacher/dashboard" replace />} />
            <Route path="dashboard" element={<TeacherHome />} />
            <Route path="schedule" element={<TeacherDashboard />} />
            <Route path="questions" element={<QuestionBankFolders />} />
            <Route path="questions/list" element={<QuestionList />} />
            <Route path="questions/create" element={<QuestionCreate />} />
            <Route path="questions/detail/:questionId" element={<QuestionDetail />} />
            <Route path="questions/detail" element={<QuestionDetail />} />
            <Route path="questions/edit/:questionId" element={<QuestionEdit />} />
            <Route path="questions/edit" element={<QuestionEdit />} />
            <Route path="questions/:subjectId/chapters/:chapterId" element={<QuestionList />} />
            <Route path="questions/:subjectId/chapters" element={<SubjectChapters />} />
            <Route path="questions/:subjectId/list" element={<QuestionList />} />
            <Route path="questions/:subjectId/create" element={<QuestionCreate />} />
            <Route path="questions/:subjectId" element={<SubjectChapters />} />

            {/* Quản lý đề thi (Exam Management) */}
            <Route path="exams" element={<ExamFolders />} />
            <Route path="exams/list" element={<ExamList />} />
            <Route path="exams/detail/:examId" element={<ExamDetail />} />
            <Route path="exams/detail" element={<ExamDetail />} />
            <Route path="exams/edit/:examId" element={<ExamEdit />} />
            <Route path="exams/edit" element={<ExamEdit />} />
            <Route path="exams/:subjectId/chapters/:chapterId" element={<ExamList />} />
            <Route path="exams/:subjectId/chapters" element={<ExamChapters />} />
            <Route path="exams/:subjectId/list" element={<ExamList />} />
            <Route path="exams/:subjectId/detail/:examId" element={<ExamDetail />} />
            <Route path="exams/:subjectId/edit/:examId" element={<ExamEdit />} />
            <Route path="exams/:subjectId/edit" element={<ExamEdit />} />
            <Route path="exams/:subjectId" element={<ExamChapters />} />
            <Route path="exam-management" element={<Navigate to="/teacher/exams" replace />} />

            {/* Quản lý ca thi và kết quả */}
            <Route path="sessions/create" element={<TeacherCreateSessionPage />} />
            <Route path="sessions" element={<TeacherSessions />} />
            <Route path="results" element={<TeacherResults />} />
            <Route path="classes" element={<TeacherDashboard />} />
            <Route path="students" element={<StudentManagement />} />
            <Route path="statistics" element={<TeacherDashboard />} />
            <Route path="settings" element={<TeacherSettings />} />
            <Route path="help" element={<TeacherDashboard />} />
            <Route path="*" element={<Navigate to="/teacher/dashboard" replace />} />
          </Route>

          {/* 6. Cổng Quản trị viên (Admin Portal) - Chỉ quản trị viên được truy cập */}
          <Route
            path="/admin"
            element={
              <ProtectedRoute allowedRoles={['admin']}>
                <AdminLayout />
              </ProtectedRoute>
            }
          >
            <Route index element={<Navigate to="/admin/dashboard" replace />} />
            <Route path="dashboard" element={<AdminDashboard />} />
            <Route path="users" element={<UserManagement />} />
            <Route path="users/create" element={<AdminUserCreate />} />
            <Route path="users/:userId" element={<AdminUserDetail />} />
            <Route path="users/detail" element={<AdminUserDetail />} />
            <Route path="users/edit/:userId" element={<AdminUserEdit />} />
            <Route path="users/edit" element={<AdminUserEdit />} />
            <Route path="notifications" element={<AdminNotificationManagement />} />
            <Route path="notifications/create" element={<AdminNotificationCreate />} />
            <Route path="notifications/edit/:notificationId" element={<AdminNotificationEdit />} />
            <Route path="notifications/edit" element={<AdminNotificationEdit />} />
            <Route path="notifications/:notificationId" element={<AdminNotificationDetail />} />
            <Route path="notifications/detail" element={<AdminNotificationDetail />} />
            {/* Ngân hàng câu hỏi kế thừa từ Giảng viên */}
            <Route path="questions" element={<QuestionBankFolders />} />
            <Route path="questions/list" element={<QuestionList />} />
            <Route path="questions/create" element={<QuestionCreate />} />
            <Route path="questions/detail/:questionId" element={<QuestionDetail />} />
            <Route path="questions/detail" element={<QuestionDetail />} />
            <Route path="questions/edit/:questionId" element={<QuestionEdit />} />
            <Route path="questions/edit" element={<QuestionEdit />} />
            <Route path="questions/:subjectId/chapters/:chapterId" element={<QuestionList />} />
            <Route path="questions/:subjectId/chapters" element={<SubjectChapters />} />
            <Route path="questions/:subjectId/list" element={<QuestionList />} />
            <Route path="questions/:subjectId/create" element={<QuestionCreate />} />
            <Route path="questions/:subjectId" element={<SubjectChapters />} />

            {/* Quản lý đề thi kế thừa từ Giảng viên */}
            <Route path="exams" element={<ExamFolders />} />
            <Route path="exams/list" element={<ExamList />} />
            <Route path="exams/detail/:examId" element={<ExamDetail />} />
            <Route path="exams/detail" element={<ExamDetail />} />
            <Route path="exams/edit/:examId" element={<ExamEdit />} />
            <Route path="exams/edit" element={<ExamEdit />} />
            <Route path="exams/:subjectId/chapters/:chapterId" element={<ExamList />} />
            <Route path="exams/:subjectId/chapters" element={<ExamChapters />} />
            <Route path="exams/:subjectId/list" element={<ExamList />} />
            <Route path="exams/:subjectId/detail/:examId" element={<ExamDetail />} />
            <Route path="exams/:subjectId/edit/:examId" element={<ExamEdit />} />
            <Route path="exams/:subjectId/edit" element={<ExamEdit />} />
            <Route path="exams/:subjectId" element={<ExamChapters />} />
            <Route path="subjects" element={<AdminSubjectManagement />} />
            <Route path="subjects/edit/:subjectId" element={<AdminSubjectEdit />} />
            <Route path="subjects/edit" element={<AdminSubjectEdit />} />
            <Route
              path="subjects/:subjectId/chapters/:chapterId/questions"
              element={<AdminChapterQuestions />}
            />
            <Route
              path="subjects/:subjectId/chapters/:chapterId/questions/create"
              element={<AdminQuestionForm />}
            />
            <Route
              path="subjects/:subjectId/chapters/:chapterId/questions/:questionId/edit"
              element={<AdminQuestionForm />}
            />
            <Route path="subjects/:subjectId" element={<AdminSubjectDetail />} />
            <Route path="subjects/detail" element={<AdminSubjectDetail />} />
            <Route path="logs" element={<AdminDashboard />} />
            <Route path="settings" element={<AdminDashboard />} />
            <Route path="help" element={<AdminDashboard />} />
            <Route path="*" element={<Navigate to="/admin/dashboard" replace />} />
          </Route>

          {/* 7. Bắt mọi route lạ -> Chuyển về RootRedirect */}
          <Route path="*" element={<RootRedirect />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}

export default App;
