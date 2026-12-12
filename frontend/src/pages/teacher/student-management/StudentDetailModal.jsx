import React from 'react';
import {
  IconClock,
  IconFileText,
} from '../../../components/ui/icons';

const STATUS_LABELS = {
  active: 'Đang hoạt động',
  inactive: 'Chưa kích hoạt',
  locked: 'Đã khóa',
};

function formatDuration(seconds) {
  if (seconds === null || seconds === undefined) return 'Chưa nộp';
  const mins = Math.floor(seconds / 60);
  const secs = seconds % 60;
  return `${mins} phút ${secs} giây`;
}

/**
 * StudentDetailModal (Chỉ xem - Read-only)
 * Hiển thị hồ sơ sinh viên và lịch sử làm bài thật từ API GET /api/v1/teacher/students/{id}
 */
export default function StudentDetailModal({
  isOpen,
  student,
  onClose,
}) {
  if (!isOpen || !student) return null;

  const getInitials = (name) => {
    if (!name) return 'SV';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  };

  const recentResults = Array.isArray(student.recentResults) ? student.recentResults : [];
  const createdDateLabel = student.createdAt
    ? new Date(student.createdAt).toLocaleDateString('vi-VN')
    : 'Chưa cập nhật';

  return (
    <div className="ee-modal-backdrop" onClick={onClose} role="dialog" aria-modal="true">
      <div
        className="ee-modal-container st-detail-modal-container"
        onClick={(e) => e.stopPropagation()}
        aria-labelledby="student-detail-title"
      >
        {/* 1. Modal Header với Avatar lớn & Thông tin tổng quan */}
        <div className="st-detail-header">
          <div className="st-detail-profile-row">
            <div
              className="st-detail-avatar-large"
              style={{ background: student.avatarColor || '#0051D5' }}
            >
              {getInitials(student.name)}
            </div>

            <div className="st-detail-header-meta">
              <div className="st-detail-name-row">
                <h2 id="student-detail-title" className="st-detail-name">
                  {student.name}
                </h2>
                <span className={`st-status-pill status-${student.status}`}>
                  <span className="st-status-dot" />
                  <span>{STATUS_LABELS[student.status] || student.status}</span>
                </span>
              </div>

              <div className="st-detail-badges-row">
                <span className="st-mssv-badge">{student.mssv}</span>
                <span className="st-detail-gender-tag">{student.gender}</span>
              </div>
            </div>
          </div>

          <button
            type="button"
            className="ee-modal-close-btn"
            onClick={onClose}
            aria-label="Đóng popup"
          >
            ✕
          </button>
        </div>

        {/* 2. Modal Body */}
        <div className="st-detail-body">
          <div className="st-detail-grid">
            {/* Cột trái: Thông tin cá nhân & liên hệ thật từ DB */}
            <div className="st-detail-card">
              <h3 className="st-detail-card-title">Thông tin hồ sơ & liên hệ</h3>
              <div className="st-info-list">
                <div className="st-info-item">
                  <span className="st-info-label">Mã số sinh viên:</span>
                  <span className="st-info-value font-mono"><strong>{student.mssv}</strong></span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Email:</span>
                  <span className="st-info-value">{student.email}</span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Số điện thoại:</span>
                  <span className="st-info-value">{student.phone || 'Chưa cập nhật'}</span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Giới tính:</span>
                  <span className="st-info-value">{student.gender || 'Khác'}</span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Số bài thi đã tham gia:</span>
                  <span className="st-info-value"><strong>{student.examsCompleted ?? 0} bài</strong></span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Điểm trung bình:</span>
                  <span className="st-info-value font-bold" style={{ color: '#0051D5' }}>
                    {student.avgScore !== null && student.avgScore !== undefined && Number(student.examsCompleted) > 0
                      ? `${Number(student.avgScore).toFixed(2)} / 10`
                      : 'Chưa có điểm'}
                  </span>
                </div>
                <div className="st-info-item">
                  <span className="st-info-label">Ngày tạo tài khoản:</span>
                  <span className="st-info-value">{createdDateLabel}</span>
                </div>
              </div>
            </div>

            {/* Cột phải: Lịch sử các bài thi gần nhất thật từ DB */}
            <div className="st-detail-card">
              <div className="st-detail-card-header-row">
                <h3 className="st-detail-card-title">Lịch sử bài thi gần đây</h3>
                <span className="st-detail-exam-count-tag">
                  {recentResults.length} bài thi
                </span>
              </div>

              <div className="st-exam-history-list">
                {recentResults.length === 0 ? (
                  <div style={{ padding: '24px 12px', textAlign: 'center', color: '#64748B', fontSize: '13.5px' }}>
                    Sinh viên chưa có lịch sử bài thi nào.
                  </div>
                ) : (
                  recentResults.map((res) => (
                    <div key={res.id} className="st-exam-item">
                      <div className="st-exam-item-left">
                        <div className="st-exam-icon-box">
                          <IconFileText width={16} height={16} color="#0051D5" />
                        </div>
                        <div className="st-exam-meta">
                          <h4 className="st-exam-title">
                            {res.exam?.title || res.session?.title || `Bài thi #${res.exam_id}`}
                          </h4>
                          <div className="st-exam-subrow">
                            <span>
                              {res.submitted_at
                                ? new Date(res.submitted_at).toLocaleDateString('vi-VN')
                                : 'Đang làm bài'}
                            </span>
                            <span>•</span>
                            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '3px' }}>
                              <IconClock width={11} height={11} color="#64748B" />
                              {formatDuration(res.duration_spent_seconds)}
                            </span>
                            {(res.violation_count ?? 0) > 0 && (
                              <>
                                <span>•</span>
                                <span style={{ color: '#DC2626', fontWeight: 600 }}>
                                  {res.violation_count} vi phạm
                                </span>
                              </>
                            )}
                          </div>
                        </div>
                      </div>

                      <div className="st-exam-item-right">
                        <span className="st-exam-score-badge">
                          {res.score !== null && res.score !== undefined
                            ? Number(res.score).toFixed(1)
                            : '--'}{' '}
                          <span style={{ fontSize: '11px', color: '#64748B' }}>/ 10</span>
                        </span>
                      </div>
                    </div>
                  ))
                )}
              </div>
            </div>
          </div>
        </div>

        {/* 3. Modal Footer (chỉ xem) */}
        <div className="ee-modal-footer" style={{ justifyContent: 'flex-end' }}>
          <div className="ee-modal-footer-actions">
            <button
              type="button"
              className="ee-modal-btn-cancel"
              onClick={onClose}
            >
              Đóng
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
