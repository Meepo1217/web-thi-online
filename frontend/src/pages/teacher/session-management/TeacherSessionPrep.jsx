import React, { useEffect, useState } from 'react';
import '../../student/pages.css';
import './teacher-sessions.css';
import { formatExamTimeRange } from './TeacherSessions';
import { antiCheatService } from '../../../services/antiCheatService';

const STATUS_DISPLAY = {
  ongoing: 'Đang mở',
  published: 'Đang mở',
  active: 'Đang mở',
  scheduled: 'Sắp mở',
  ended: 'Đã kết thúc',
  closed: 'Đã kết thúc',
  draft: 'Bản nháp',
};

const RESULT_STATUS_DISPLAY = {
  in_progress: { label: 'Đang làm bài', pillClass: 'in-progress' },
  submitted: { label: 'Đã nộp bài', pillClass: 'submitted' },
  auto_submitted: { label: 'Tự động thu bài', pillClass: 'submitted' },
  graded: { label: 'Đã chấm điểm', pillClass: 'submitted' },
  disqualified: { label: 'Đình chỉ thi', pillClass: 'disqualified' },
};

const PENALTY_MODE_LABELS = {
  none: 'Không trừ điểm vi phạm',
  proportional: 'Trừ điểm theo tỷ lệ vi phạm / giới hạn',
  zero_on_limit: '0 điểm nếu chạm ngưỡng vi phạm tối đa',
  zero_any: '0 điểm ngay khi phát hiện vi phạm',
};

/**
 * TeacherSessionPrep
 * Giao diện chi tiết phòng thi dành cho Giảng viên (đồng bộ dữ liệu thật từ API).
 */
export default function TeacherSessionPrep({
  session,
  onBack,
  onOpenMonitor,
}) {
  const currentSession = session || {};
  const rawSession = currentSession.raw || {};
  const isPractice =
    currentSession.sessionType === 'practice' ||
    currentSession.type === 'practice' ||
    rawSession.session_type === 'practice';

  const [activeTab, setActiveTab] = useState('students');
  const [students, setStudents] = useState([]);
  const [isLoadingStudents, setIsLoadingStudents] = useState(Boolean(currentSession.id));
  const [studentsError, setStudentsError] = useState('');

  useEffect(() => {
    if (!currentSession?.id) {
      setIsLoadingStudents(false);
      return undefined;
    }

    let cancelled = false;
    setIsLoadingStudents(true);
    setStudentsError('');

    antiCheatService
      .getSessionMonitor(currentSession.id)
      .then((res) => {
        if (cancelled) return;
        const rows = Array.isArray(res?.data?.students) ? res.data.students : [];
        setStudents(rows);
      })
      .catch(() => {
        if (!cancelled) {
          setStudents([]);
          setStudentsError('Không thể tải danh sách thí sinh trong phòng thi.');
        }
      })
      .finally(() => {
        if (!cancelled) setIsLoadingStudents(false);
      });

    return () => {
      cancelled = true;
    };
  }, [currentSession?.id]);

  const statusText = STATUS_DISPLAY[currentSession.status] || currentSession.status || 'Đang mở';
  const subjectOrExam =
    currentSession.school ||
    rawSession.exam?.subject?.name ||
    rawSession.exam?.title ||
    '';

  const maxViolations = rawSession.max_violations ?? 5;
  const fullScreenLock = Boolean(rawSession.full_screen_lock ?? true);
  const blockTabSwitch = Boolean(rawSession.block_tab_switch ?? true);
  const penaltyLabel =
    PENALTY_MODE_LABELS[rawSession.violation_penalty_mode || 'proportional'] ||
    PENALTY_MODE_LABELS.proportional;

  return (
    <main className="prep-main-canvas" style={{ width: '100%', maxWidth: '960px', margin: '0 auto', padding: 0, background: 'transparent' }}>
      <div className="prep-main-container" style={{ width: '100%', maxWidth: '960px', gap: '20px' }}>

        {/* Breadcrumb điều hướng */}
        <div className="prep-breadcrumb-title">
          <button type="button" className="btn-back-link" onClick={onBack}>
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" />
            </svg>
            Quản lý ca thi
          </button>
          <span>/</span>
          <span>Chi tiết phòng thi: {currentSession.room || `CA-${currentSession.id}`}</span>
        </div>

        {/* KHUNG THỐNG NHẤT: THÔNG TIN PHÒNG THI & NÚT GIÁM SÁT TRỰC TIẾP */}
        <section className="teacher-prep-unified-card">
          <div className="teacher-prep-card-top">
            <div className="teacher-prep-badge-group">
              <span className={`teacher-prep-badge ${isPractice ? 'practice-badge' : 'official-badge'}`}>
                {isPractice ? 'Thi thử (Công khai)' : 'Kỳ thi chính thức'}
              </span>
              <span className="teacher-prep-badge room-badge">
                Mã phòng: {currentSession.room || `CA-${currentSession.id}`}
              </span>
              <span className="teacher-prep-badge status-badge">
                <span className="live-dot-mini" /> {statusText}
              </span>
            </div>

            <h1 className="teacher-prep-title">{currentSession.title || 'Ca thi trực tuyến'}</h1>

            {subjectOrExam && (
              <div className="teacher-prep-dept">{subjectOrExam}</div>
            )}
          </div>

          <div className="teacher-prep-info-grid">
            <div className="teacher-prep-info-item">
              <span className="teacher-prep-info-label">Ngày mở phòng:</span>
              <span className="teacher-prep-info-value">{currentSession.date || 'Hôm nay'}</span>
            </div>

            <div className="teacher-prep-info-item">
              <span className="teacher-prep-info-label">Thời lượng làm bài:</span>
              <span className="teacher-prep-info-value">{currentSession.duration || '45 phút'}</span>
            </div>

            <div className="teacher-prep-info-item">
              <span className="teacher-prep-info-label">Số lượng câu hỏi:</span>
              <span className="teacher-prep-info-value">{currentSession.questions || '0 câu'}</span>
            </div>

            <div className="teacher-prep-info-item">
              <span className="teacher-prep-info-label">Thời gian thi:</span>
              <span className="teacher-prep-info-value">{formatExamTimeRange(currentSession)}</span>
            </div>
          </div>

          <div className="teacher-prep-card-bottom">
            <div className="teacher-prep-card-note">
              {isPractice
                ? '* Phòng thi công khai (Public): Sinh viên thấy trực tiếp trên trang chủ và có thể vào làm bài ngay.'
                : `* Sinh viên nhập mã phòng "${currentSession.room || ''}" vào ô tìm kiếm để vào phòng thi (không cần mã PIN).`}
            </div>

            <button
              type="button"
              className="btn-start-exam-lg"
              onClick={() => onOpenMonitor(currentSession)}
              title="Mở bảng giám sát trực tiếp ca thi này"
            >
              <span className="live-pulse-dot-wrap">
                <span className="live-pulse-ping" />
                <span className="live-pulse-dot" />
              </span>
              <span>Vào giám sát ca thi trực tiếp</span>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <line x1="5" y1="12" x2="19" y2="12" />
                <polyline points="12 5 19 12 12 19" />
              </svg>
            </button>
          </div>
        </section>

        {/* KHỐI 2: DANH SÁCH THÍ SINH THẬT & QUY CHẾ GIÁM SÁT */}
        <section className="prep-tabs-card">
          <div className="prep-tab-headers">
            <button
              type="button"
              className={`prep-tab-btn ${activeTab === 'students' ? 'active' : ''}`}
              onClick={() => setActiveTab('students')}
            >
              <span>Danh sách thí sinh tham gia</span>
              <span className="prep-tab-badge">{students.length}</span>
            </button>
            <button
              type="button"
              className={`prep-tab-btn ${activeTab === 'rules' ? 'active' : ''}`}
              onClick={() => setActiveTab('rules')}
            >
              <span>Quy chế giám sát &amp; Phòng thi</span>
            </button>
          </div>

          <div className="prep-tab-body">
            {activeTab === 'students' ? (
              <div style={{ overflowX: 'auto' }}>
                {isLoadingStudents ? (
                  <div style={{ textAlign: 'center', padding: '28px', color: '#64748B', fontSize: '13.5px' }}>
                    Đang tải danh sách thí sinh trong phòng thi...
                  </div>
                ) : studentsError ? (
                  <div style={{ textAlign: 'center', padding: '28px', color: '#DC2626', fontSize: '13.5px' }}>
                    {studentsError}
                  </div>
                ) : students.length === 0 ? (
                  <div style={{ textAlign: 'center', padding: '28px', color: '#64748B', fontSize: '13.5px' }}>
                    Chưa có thí sinh nào vào phòng thi này.
                  </div>
                ) : (
                  <table className="session-students-table" style={{ width: '100%' }}>
                    <thead>
                      <tr>
                        <th style={{ width: '50px', textAlign: 'center' }}>STT</th>
                        <th>Mã sinh viên</th>
                        <th>Họ và tên thí sinh</th>
                        <th>Email</th>
                        <th style={{ textAlign: 'center' }}>Vi phạm</th>
                        <th style={{ textAlign: 'center' }}>Điểm</th>
                        <th style={{ textAlign: 'center' }}>Trạng thái</th>
                      </tr>
                    </thead>
                    <tbody>
                      {students.map((st, idx) => {
                        const meta = RESULT_STATUS_DISPLAY[st.status] || {
                          label: st.status || 'Đang thi',
                          pillClass: 'in-progress',
                        };
                        return (
                          <tr key={st.result_id || idx}>
                            <td style={{ textAlign: 'center' }}>{idx + 1}</td>
                            <td>
                              <strong style={{ fontFamily: 'monospace', color: '#0051D5' }}>
                                {st.student_code || '---'}
                              </strong>
                            </td>
                            <td style={{ fontWeight: 600, color: '#0B1C30' }}>{st.student_name || 'Thí sinh'}</td>
                            <td style={{ color: '#64748B' }}>{st.student_email || '—'}</td>
                            <td style={{ textAlign: 'center', fontWeight: 700, color: st.violation_count > 0 ? '#DC2626' : '#059669' }}>
                              {st.violation_count ?? 0}{maxViolations > 0 ? `/${maxViolations}` : ''}
                            </td>
                            <td style={{ textAlign: 'center', fontWeight: 700, color: '#0B1C30' }}>
                              {st.score !== null && st.score !== undefined ? Number(st.score).toFixed(2) : '—'}
                            </td>
                            <td style={{ textAlign: 'center' }}>
                              <span className={`session-student-pill ${meta.pillClass}`}>{meta.label}</span>
                            </td>
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                )}
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                <div className="prep-rule-card">
                  <div className="prep-rule-num">1</div>
                  <div>
                    <strong>Cách thức vào phòng:</strong>{' '}
                    {isPractice
                      ? 'Phòng thi công khai trên cổng Sinh viên, thí sinh bấm chọn để thi thử trực tiếp.'
                      : `Thí sinh nhập đúng mã phòng "${currentSession.room || ''}" vào ô tìm kiếm trên trang Sinh viên để vào làm bài (không cần mã PIN).`}
                  </div>
                </div>
                <div className="prep-rule-card">
                  <div className="prep-rule-num">2</div>
                  <div>
                    <strong>Giám sát chống gian lận:</strong>{' '}
                    {fullScreenLock ? 'Bật khóa toàn màn hình. ' : ''}
                    {blockTabSwitch ? 'Bật phát hiện chuyển tab, chụp màn hình & che màn hình đen 0ms. ' : ''}
                    Giới hạn vi phạm tối đa: {maxViolations > 0 ? `${maxViolations} lần` : 'Không giới hạn'}.
                  </div>
                </div>
                <div className="prep-rule-card">
                  <div className="prep-rule-num">3</div>
                  <div>
                    <strong>Quy chế xử phạt vi phạm:</strong> {penaltyLabel}.
                  </div>
                </div>
              </div>
            )}
          </div>
        </section>

      </div>
    </main>
  );
}
