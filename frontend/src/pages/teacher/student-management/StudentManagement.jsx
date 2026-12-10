import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { Link } from 'react-router-dom';
import {
  IconSearch,
  IconUser,
  IconCheck,
  IconEye,
} from '../../../components/ui/icons';
import StudentDetailModal from './StudentDetailModal';
import { studentService } from '../../../services/studentService';
import { getApiErrorMessage } from '../../../services/apiClient';
import './student-management.css';

const GENDER_LABEL = {
  male: 'Nam',
  female: 'Nữ',
  other: 'Khác',
};

const STATUS_META = {
  active: { label: 'Đang hoạt động', bg: '#DCFCE7', color: '#166534' },
  inactive: { label: 'Chưa kích hoạt', bg: '#FEF3C7', color: '#92400E' },
  locked: { label: 'Đã khóa', bg: '#FEE2E2', color: '#991B1B' },
};

function mapStudentFromApi(s) {
  return {
    id: s.id,
    name: s.name,
    email: s.email,
    mssv: s.student_code || `SV-${s.id}`,
    className: 'Hệ thống',
    gender: GENDER_LABEL[s.gender] || 'Khác',
    phone: s.phone || 'Chưa cập nhật',
    status: s.status || 'active',
    examsCompleted: s.exam_results_count ?? 0,
    avgScore: s.avg_score ?? 0,
    recentResults: s.recent_results || [],
    createdAt: s.created_at,
  };
}

/**
 * StudentManagement - Trang XEM danh sách sinh viên (chỉ xem - Read-only)
 */
export default function StudentManagement() {
  const [students, setStudents] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedStatus, setSelectedStatus] = useState('all');
  const [detailModalState, setDetailModalState] = useState({
    isOpen: false,
    student: null,
  });
  const [alertInfo, setAlertInfo] = useState(null);

  const fetchStudents = useCallback(async () => {
    setIsLoading(true);
    setAlertInfo(null);
    try {
      const response = await studentService.getStudents();
      const rows = Array.isArray(response?.data) ? response.data : [];
      setStudents(rows.map(mapStudentFromApi));
    } catch (error) {
      setAlertInfo({
        type: 'error',
        message: getApiErrorMessage(error, 'Không thể tải danh sách sinh viên.'),
      });
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchStudents();
  }, [fetchStudents]);

  const kpis = useMemo(() => {
    const total = students.length;
    const active = students.filter((s) => s.status === 'active').length;
    const withScores = students.filter((s) => Number(s.examsCompleted) > 0);
    const avg =
      withScores.length > 0
        ? (
            withScores.reduce((acc, s) => acc + (Number(s.avgScore) || 0), 0) /
            withScores.length
          ).toFixed(2)
        : '0.00';

    return { total, active, avg };
  }, [students]);

  const filteredStudents = useMemo(() => {
    return students.filter((s) => {
      const q = searchTerm.trim().toLowerCase();
      const matchSearch =
        !q ||
        s.name.toLowerCase().includes(q) ||
        s.mssv.toLowerCase().includes(q) ||
        s.email.toLowerCase().includes(q);

      const matchStatus = selectedStatus === 'all' || s.status === selectedStatus;
      return matchSearch && matchStatus;
    });
  }, [students, searchTerm, selectedStatus]);

  const handleOpenDetailModal = async (student) => {
    setDetailModalState({ isOpen: true, student });
    try {
      const res = await studentService.getStudentDetail(student.id);
      if (res?.data) {
        setDetailModalState({ isOpen: true, student: mapStudentFromApi(res.data) });
      }
    } catch {
      // Giữ thông tin cơ bản đã có
    }
  };

  const getInitials = (name) => {
    if (!name) return 'SV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  return (
    <div className="st-page-container">
      <nav className="st-breadcrumb-nav" aria-label="Breadcrumb">
        <Link to="/teacher/dashboard" className="st-breadcrumb-link">
          Trang chủ Giảng viên
        </Link>
        <span className="st-breadcrumb-sep">/</span>
        <span className="st-breadcrumb-current">Danh sách sinh viên</span>
      </nav>

      <div className="st-header-banner">
        <div className="st-header-left">
          <h1 className="st-page-title">Danh sách sinh viên & thí sinh</h1>
          <p className="st-page-subtitle">
            Chế độ xem thông tin sinh viên và kết quả thi đồng bộ từ Supabase
          </p>
        </div>
      </div>

      {alertInfo && (
        <div
          style={{
            marginBottom: '16px',
            padding: '10px 20px',
            borderRadius: '6px',
            fontSize: '14px',
            background: alertInfo.type === 'error' ? '#FEE2E2' : '#DCFCE7',
            color: alertInfo.type === 'error' ? '#991B1B' : '#166534',
            border: `1px solid ${alertInfo.type === 'error' ? '#FCA5A5' : '#86EFAC'}`,
          }}
        >
          {alertInfo.message}
        </div>
      )}

      <div className="st-kpi-grid">
        <div className="st-kpi-card">
          <div className="st-kpi-icon-box" style={{ background: '#EFF4FF', color: '#0051D5' }}>
            <IconUser width={20} height={20} color="#0051D5" />
          </div>
          <div className="st-kpi-info">
            <span className="st-kpi-value">{kpis.total}</span>
            <span className="st-kpi-label">Tổng số sinh viên</span>
          </div>
        </div>

        <div className="st-kpi-card">
          <div className="st-kpi-icon-box" style={{ background: '#DCFCE7', color: '#166534' }}>
            <IconCheck width={20} height={20} color="#166534" />
          </div>
          <div className="st-kpi-info">
            <span className="st-kpi-value">{kpis.active}</span>
            <span className="st-kpi-label">Đang hoạt động</span>
          </div>
        </div>

        <div className="st-kpi-card">
          <div className="st-kpi-icon-box" style={{ background: '#F3E8FF', color: '#7C3AED' }}>
            📊
          </div>
          <div className="st-kpi-info">
            <span className="st-kpi-value">{kpis.avg}</span>
            <span className="st-kpi-label">Điểm trung bình</span>
          </div>
        </div>
      </div>

      <div className="st-filter-toolbar">
        <div className="st-filter-left">
          <div className="st-search-box">
            <IconSearch width={16} height={16} color="#76777D" />
            <input
              type="text"
              placeholder="Tìm kiếm theo Tên, MSSV, Email sinh viên..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="st-search-input"
            />
          </div>
        </div>

        <div className="st-filter-right">
          <select
            value={selectedStatus}
            onChange={(e) => setSelectedStatus(e.target.value)}
            className="st-filter-select"
          >
            <option value="all">Tất cả trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="inactive">Chưa kích hoạt</option>
            <option value="locked">Đã khóa</option>
          </select>

          {(searchTerm || selectedStatus !== 'all') && (
            <button
              type="button"
              className="st-btn-clear-filter"
              onClick={() => {
                setSearchTerm('');
                setSelectedStatus('all');
              }}
            >
              Đặt lại bộ lọc
            </button>
          )}
        </div>
      </div>

      <div className="st-table-wrapper">
        <table className="st-table">
          <thead>
            <tr>
              <th>Sinh viên / Thí sinh</th>
              <th>Mã sinh viên</th>
              <th>Giới tính</th>
              <th>Số điện thoại</th>
              <th>Lượt thi / Điểm TB</th>
              <th>Trạng thái</th>
              <th style={{ textAlign: 'right' }}>Xem</th>
            </tr>
          </thead>
          <tbody>
            {isLoading ? (
              <tr>
                <td colSpan="7" style={{ textAlign: 'center', padding: '32px', color: '#64748B' }}>
                  Đang tải danh sách sinh viên từ máy chủ...
                </td>
              </tr>
            ) : filteredStudents.length === 0 ? (
              <tr>
                <td colSpan="7">
                  <div className="st-empty-state">
                    <span className="st-empty-icon">🔍</span>
                    <h3 className="st-empty-title">Không tìm thấy sinh viên nào</h3>
                    <p className="st-empty-desc">
                      Thử thay đổi từ khóa tìm kiếm hoặc bộ lọc trạng thái.
                    </p>
                  </div>
                </td>
              </tr>
            ) : (
              filteredStudents.map((student) => {
                const statusMeta = STATUS_META[student.status] || STATUS_META.active;
                return (
                  <tr key={student.id}>
                    <td>
                      <div className="st-student-cell">
                        <div className="st-avatar">{getInitials(student.name)}</div>
                        <div className="st-student-meta">
                          <span className="st-student-name">{student.name}</span>
                          <span className="st-student-email">{student.email}</span>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span className="st-mssv-badge">{student.mssv}</span>
                    </td>
                    <td>{student.gender}</td>
                    <td>{student.phone}</td>
                    <td>
                      <strong>{student.examsCompleted}</strong> lượt • TB:{' '}
                      <strong>{student.avgScore}</strong>
                    </td>
                    <td>
                      <span
                        className="st-status-pill"
                        style={{ backgroundColor: statusMeta.bg, color: statusMeta.color }}
                      >
                        {statusMeta.label}
                      </span>
                    </td>
                    <td style={{ textAlign: 'right' }}>
                      <button
                        type="button"
                        className="st-action-btn"
                        onClick={() => handleOpenDetailModal(student)}
                        title="Xem chi tiết hồ sơ sinh viên"
                      >
                        <IconEye width={15} height={15} color="#0051D5" />
                      </button>
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
      </div>

      <StudentDetailModal
        isOpen={detailModalState.isOpen}
        student={detailModalState.student}
        onClose={() => setDetailModalState({ isOpen: false, student: null })}
      />
    </div>
  );
}
