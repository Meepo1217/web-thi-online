import React, { useState, useEffect, useCallback } from 'react';
import { useNavigate } from '../../../shims/react-router-dom';
import { antiCheatService } from '../../../services/antiCheatService';
import { sessionService } from '../../../services/sessionService';
import { getApiErrorMessage } from '../../../services/apiClient';

const PENALTY_MODE_LABEL = {
  proportional: 'Trừ % theo tỷ lệ vi phạm',
  zero_on_limit: 'Chạm ngưỡng → 0 điểm',
  zero_any: 'Vi phạm ≥ 1 lần → 0 điểm',
  none: 'Chỉ ghi log (không trừ điểm)',
};

const LATE_POLICY_LABEL = {
  auto_submit: 'Hết giờ: Tự thu bài & chấm',
  zero_score: 'Hết giờ chưa nộp: 0 điểm',
};

const VIOLATION_TYPE_SHORT = {
  screenshot_attempt: 'Chụp màn hình',
  tab_switch: 'Chuyển tab',
  window_blur: 'Rời cửa sổ',
  exit_fullscreen: 'Thoát toàn màn hình',
  copy_paste: 'Sao chép / Chuột phải',
  devtools_open: 'Mở DevTools',
  ip_changed: 'Đổi IP',
  teacher_warning: 'Cảnh báo giám thị',
};

/**
 * TeacherSessionMonitorModal
 * Popup giám sát trực tiếp phòng thi / ca thi thời gian thực (nối 100% API thật):
 * - GET /api/v1/teacher/sessions/{id}/monitor (tự đồng bộ mỗi 5 giây)
 * - POST /api/v1/teacher/results/{id}/warn
 * - POST /api/v1/teacher/results/{id}/disqualify
 * - POST /api/v1/teacher/sessions/{id}/force-end
 */
export default function TeacherSessionMonitorModal({
  isOpen,
  session,
  onClose,
  onShowAlert,
  onSessionUpdated,
}) {
  const navigate = useNavigate();
  const [snapshot, setSnapshot] = useState(null);
  const [isLoading, setIsLoading] = useState(false);
  const [actionBusyId, setActionBusyId] = useState(null);

  const sessionId = session?.id;

  const fetchMonitorSnapshot = useCallback(async (silent = false) => {
    if (!sessionId || !/^\d+$/.test(String(sessionId))) return;
    if (!silent) setIsLoading(true);
    try {
      const res = await antiCheatService.getSessionMonitor(sessionId);
      setSnapshot(res?.data || null);
    } catch (error) {
      if (!silent) {
        onShowAlert?.('error', getApiErrorMessage(error, 'Không thể tải dữ liệu giám sát phòng thi.'));
      }
    } finally {
      if (!silent) setIsLoading(false);
    }
  }, [sessionId, onShowAlert]);

  useEffect(() => {
    if (!isOpen || !sessionId) return undefined;

    fetchMonitorSnapshot(false);
    const intervalId = setInterval(() => {
      fetchMonitorSnapshot(true);
    }, 5000);

    return () => clearInterval(intervalId);
  }, [isOpen, sessionId, fetchMonitorSnapshot]);

  if (!isOpen || !session) return null;

  const liveSession = snapshot?.session;
  const stats = snapshot?.stats || {
    total_students: 0,
    in_progress_count: 0,
    submitted_count: 0,
    disqualified_count: 0,
    warning_students_count: 0,
    total_violations: 0,
  };
  const students = Array.isArray(snapshot?.students) ? snapshot.students : [];
  const antiCheating = liveSession?.anti_cheating || {};

  const handleForceEndSession = async () => {
    if (
      !window.confirm(
        `Bạn có chắc muốn THU BÀI toàn bộ thí sinh và ĐÓNG phòng thi "${session.title}"?\nSau khi thu bài, không ai có thể vào hoặc tiếp tục làm bài được nữa.`
      )
    ) {
      return;
    }
    setActionBusyId('force-end');
    try {
      const res = await sessionService.forceEnd(sessionId);
      const count = res?.data?.auto_submitted_count ?? 0;
      onShowAlert?.(
        'success',
        `Đã thu bài (${count} bài) và đóng phòng thi vĩnh viễn! Không ai có thể làm bài này được nữa.`
      );
      await fetchMonitorSnapshot(true);
      onSessionUpdated?.();
    } catch (error) {
      onShowAlert?.('error', getApiErrorMessage(error, 'Không thể kết thúc ca thi.'));
    } finally {
      setActionBusyId(null);
    }
  };

  const handleCollectStudent = async (st) => {
    if (!window.confirm(`Thu bài làm hiện tại của thí sinh ${st.name} (${st.student_code}) và chấm điểm ngay?`)) {
      return;
    }
    setActionBusyId(`collect-${st.result_id}`);
    try {
      const res = await antiCheatService.collectStudent(st.result_id);
      const collectedScore = res?.data?.score;
      onShowAlert?.(
        'success',
        `Đã thu bài của ${st.name}${collectedScore !== null && collectedScore !== undefined ? ` (${Number(collectedScore).toFixed(2)} điểm)` : ''}!`
      );
      await fetchMonitorSnapshot(true);
      onSessionUpdated?.();
    } catch (error) {
      onShowAlert?.('error', getApiErrorMessage(error, 'Không thể thu bài thí sinh.'));
    } finally {
      setActionBusyId(null);
    }
  };

  const handleOpenResultsPage = (resultId = null) => {
    onClose?.();
    navigate('/teacher/results', {
      state: {
        sessionId,
        ...(resultId ? { resultId } : {}),
      },
    });
  };

  const handleWarnStudent = async (st) => {
    const message = window.prompt(
      `Nhập nội dung cảnh báo gửi tới thí sinh ${st.name} (${st.student_code}):`,
      'Đề nghị tập trung làm bài, không chuyển tab hoặc chụp màn hình!'
    );
    if (!message || !message.trim()) return;

    setActionBusyId(`warn-${st.result_id}`);
    try {
      await antiCheatService.warnStudent(st.result_id, message.trim());
      onShowAlert?.('success', `Đã gửi cảnh báo tới thí sinh ${st.name}.`);
      await fetchMonitorSnapshot(true);
    } catch (error) {
      onShowAlert?.('error', getApiErrorMessage(error, 'Không thể gửi cảnh báo thí sinh.'));
    } finally {
      setActionBusyId(null);
    }
  };

  const handleDisqualifyStudent = async (st) => {
    const reason = window.prompt(
      `Nhập lý do đình chỉ thi thí sinh ${st.name} (${st.student_code}):`,
      'Vi phạm quy chế chống gian lận phòng thi'
    );
    if (!reason || !reason.trim()) return;

    const zeroScore = window.confirm(
      'Bấm OK để cho 0.00 điểm luôn.\nBấm Cancel để thu bài và chấm điểm trừ theo % tỷ lệ vi phạm hiện tại.'
    );

    setActionBusyId(`disq-${st.result_id}`);
    try {
      const res = await antiCheatService.disqualifyStudent(st.result_id, {
        reason: reason.trim(),
        zeroScore,
      });
      onShowAlert?.('success', res?.message || `Đã đình chỉ thí sinh ${st.name}.`);
      await fetchMonitorSnapshot(true);
      onSessionUpdated?.();
    } catch (error) {
      onShowAlert?.('error', getApiErrorMessage(error, 'Không thể đình chỉ thí sinh.'));
    } finally {
      setActionBusyId(null);
    }
  };

  return (
    <div className="session-modal-overlay" onClick={onClose} role="dialog" aria-modal="true">
      <div className="session-modal-box" style={{ maxWidth: '940px' }} onClick={(e) => e.stopPropagation()}>
        {/* Header Modal */}
        <div className="session-modal-header">
          <div className="session-modal-header-meta">
            <h2 className="session-modal-title">
              🔴 Giám sát trực tiếp: {liveSession?.room || session.room || 'TRỰC TUYẾN'}
            </h2>
            <p className="session-modal-subtitle">
              {liveSession?.title || session.title} • Thời lượng:{' '}
              <strong style={{ color: '#0051D5' }}>{liveSession?.duration ?? session.duration} phút</strong>
              {' • '}Tự động cập nhật mỗi 5 giây
            </p>
          </div>
          <button type="button" className="session-modal-close-btn" onClick={onClose} aria-label="Đóng">
            ✕
          </button>
        </div>

        {/* Body Modal */}
        <div className="session-modal-body">
          {/* Thanh quy chế chống gian lận của ca thi */}
          <div
            style={{
              display: 'flex',
              flexWrap: 'wrap',
              gap: '8px',
              marginBottom: '14px',
              padding: '10px 12px',
              background: '#F8FAFF',
              border: '1px solid #DCE9FF',
              borderRadius: '8px',
              fontSize: '12.5px',
              color: '#1E3A8A',
            }}
          >
            <span>🛡️ Ngưỡng vi phạm: <strong>{antiCheating.max_violations ?? 5} lần</strong></span>
            <span>•</span>
            <span>⚖️ {PENALTY_MODE_LABEL[antiCheating.violation_penalty_mode] || 'Trừ % theo tỷ lệ'}</span>
            <span>•</span>
            <span>⏱️ {LATE_POLICY_LABEL[antiCheating.late_submit_policy] || 'Tự động thu bài'}</span>
          </div>

          {/* Dải thống kê nhanh */}
          <div className="session-monitor-stats">
            <div className="session-stat-card">
              <span className="session-stat-label">Tổng số thí sinh</span>
              <span className="session-stat-val">{stats.total_students}</span>
            </div>
            <div className="session-stat-card">
              <span className="session-stat-label">Đang làm bài</span>
              <span className="session-stat-val" style={{ color: '#0051D5' }}>{stats.in_progress_count}</span>
            </div>
            <div className="session-stat-card">
              <span className="session-stat-label">Đã nộp / Đình chỉ</span>
              <span className="session-stat-val" style={{ color: '#059669' }}>
                {stats.submitted_count + stats.disqualified_count}
              </span>
            </div>
            <div className="session-stat-card">
              <span className="session-stat-label">Lượt vi phạm ghi nhận</span>
              <span className="session-stat-val" style={{ color: '#DC2626' }}>{stats.total_violations}</span>
            </div>
          </div>

          {/* Bảng danh sách thí sinh */}
          <div className="session-students-table-wrap">
            {isLoading && students.length === 0 ? (
              <div style={{ padding: '28px', textAlign: 'center', color: '#64748B', fontSize: '13.5px' }}>
                Đang tải danh sách thí sinh trong phòng thi...
              </div>
            ) : students.length === 0 ? (
              <div style={{ padding: '28px', textAlign: 'center', color: '#64748B', fontSize: '13.5px' }}>
                Chưa có thí sinh nào vào phòng thi này.
              </div>
            ) : (
              <table className="session-students-table">
                <thead>
                  <tr>
                    <th>MSSV</th>
                    <th>Họ và tên</th>
                    <th>Tiến độ</th>
                    <th>Trạng thái & Điểm</th>
                    <th>Vi phạm / Phạt</th>
                    <th>Thao tác giám thị</th>
                  </tr>
                </thead>
                <tbody>
                  {students.map((st) => {
                    const latestViolation = st.recent_violations?.[0];
                    const isWorking = st.status === 'in_progress';
                    return (
                      <tr key={st.result_id}>
                        <td><strong className="font-mono">{st.student_code}</strong></td>
                        <td>
                          <div style={{ fontWeight: 600, color: '#0B1C30' }}>{st.name}</div>
                          <div style={{ fontSize: '11.5px', color: '#64748B' }}>{st.email}</div>
                        </td>
                        <td>
                          <span style={{ fontWeight: 600, color: '#0051D5' }}>
                            {st.answered_count}/{st.total_questions}
                          </span>
                        </td>
                        <td>
                          {st.status === 'disqualified' ? (
                            <span className="session-student-pill warning" style={{ background: '#FEE2E2', color: '#B91C1C' }}>
                              🚫 Đình chỉ ({st.score ?? 0}đ)
                            </span>
                          ) : !isWorking ? (
                            <span className="session-student-pill submitted">
                              ✓ Đã nộp ({st.score ?? 0}đ)
                            </span>
                          ) : (
                            <span className="session-student-pill working">
                              ● Đang làm
                            </span>
                          )}
                        </td>
                        <td>
                          {st.violation_count > 0 ? (
                            <div>
                              <span className="session-student-pill warning">
                                ⚠️ {st.violation_count}/{antiCheating.max_violations || '∞'}
                                {st.penalty_percent > 0 ? ` (-${st.penalty_percent}%)` : ''}
                              </span>
                              {latestViolation && (
                                <div style={{ fontSize: '11px', color: '#991B1B', marginTop: '3px' }}>
                                  {VIOLATION_TYPE_SHORT[latestViolation.type] || latestViolation.type}
                                </div>
                              )}
                            </div>
                          ) : (
                            <span style={{ color: '#059669', fontSize: '12px', fontWeight: 600 }}>An toàn</span>
                          )}
                        </td>
                        <td>
                          <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
                            {isWorking && (
                              <button
                                type="button"
                                disabled={actionBusyId === `collect-${st.result_id}`}
                                onClick={() => handleCollectStudent(st)}
                                style={{
                                  padding: '4px 8px',
                                  fontSize: '11.5px',
                                  fontWeight: 600,
                                  borderRadius: '6px',
                                  border: '1px solid #BFDBFE',
                                  background: '#EFF6FF',
                                  color: '#1D4ED8',
                                  cursor: 'pointer',
                                }}
                              >
                                Thu bài
                              </button>
                            )}
                            {!isWorking && (
                              <button
                                type="button"
                                onClick={() => handleOpenResultsPage(st.result_id)}
                                style={{
                                  padding: '4px 8px',
                                  fontSize: '11.5px',
                                  fontWeight: 600,
                                  borderRadius: '6px',
                                  border: '1px solid #BBF7D0',
                                  background: '#F0FDF4',
                                  color: '#15803D',
                                  cursor: 'pointer',
                                }}
                              >
                                Xem kết quả
                              </button>
                            )}
                            <button
                              type="button"
                              disabled={actionBusyId === `warn-${st.result_id}`}
                              onClick={() => handleWarnStudent(st)}
                              style={{
                                padding: '4px 8px',
                                fontSize: '11.5px',
                                fontWeight: 600,
                                borderRadius: '6px',
                                border: '1px solid #FDE68A',
                                background: '#FFFBEB',
                                color: '#B45309',
                                cursor: 'pointer',
                              }}
                            >
                              Cảnh báo
                            </button>
                            {st.status !== 'disqualified' && (
                              <button
                                type="button"
                                disabled={actionBusyId === `disq-${st.result_id}`}
                                onClick={() => handleDisqualifyStudent(st)}
                                style={{
                                  padding: '4px 8px',
                                  fontSize: '11.5px',
                                  fontWeight: 600,
                                  borderRadius: '6px',
                                  border: '1px solid #FECACA',
                                  background: '#FEF2F2',
                                  color: '#B91C1C',
                                  cursor: 'pointer',
                                }}
                              >
                                Đình chỉ
                              </button>
                            )}
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            )}
          </div>
        </div>

        {/* Footer Modal */}
        <div className="session-modal-footer">
          <button
            type="button"
            className="btn-session-end"
            disabled={actionBusyId !== null || liveSession?.status === 'ended'}
            onClick={handleForceEndSession}
          >
            {liveSession?.status === 'ended'
              ? '🔒 Đã thu bài & Đóng phòng'
              : actionBusyId === 'force-end'
                ? 'Đang thu bài...'
                : 'Thu bài & Đóng phòng thi'}
          </button>
        </div>
      </div>
    </div>
  );
}
