import React, { useState, useMemo, useEffect, useCallback, useRef } from 'react';
import { Link, useLocation } from '../../../shims/react-router-dom';
import {
  IconSearch,
  IconExcel,
  IconEye,
  IconFileText,
  IconCheck,
  IconTrendUp,
  IconSparkles
} from '../../../components/ui/icons';
import ExamResultPage from '../../student/ExamResultPage';
import { resultService } from '../../../services/resultService';
import { getApiErrorMessage } from '../../../services/apiClient';
import './teacher-results.css';

function computeRank(score, status) {
  if (status === 'disqualified') return 'Đình chỉ thi';
  if (status === 'in_progress' || score === null || score === undefined) return 'Đang thi';
  if (score >= 9.0) return 'Xuất sắc';
  if (score >= 8.0) return 'Giỏi';
  if (score >= 6.5) return 'Khá';
  if (score >= 5.0) return 'Trung bình';
  return 'Chưa đạt';
}

function formatDurationSeconds(seconds) {
  if (!seconds && seconds !== 0) return 'Đang làm bài';
  const mins = Math.floor(seconds / 60);
  const secs = seconds % 60;
  return `${mins} phút ${secs} giây`;
}

export default function TeacherResults() {
  const location = useLocation();
  const initialSessionId = location.state?.sessionId || null;
  const initialResultId = location.state?.resultId || null;
  const handledDeepLinkResultRef = useRef(false);

  const [sessions, setSessions] = useState([]);
  const [isLoadingSessions, setIsLoadingSessions] = useState(true);
  const [isLoadingResults, setIsLoadingResults] = useState(false);
  const [isLoadingDetail, setIsLoadingDetail] = useState(false);

  // selectedSession: null => Menu Kết quả (Tên bài thi); object => Danh sách kết quả của bài thi đó
  const [selectedSession, setSelectedSession] = useState(null);
  // viewingStudent: null => Danh sách sinh viên; object => Chi tiết bài làm 1 người
  const [viewingStudent, setViewingStudent] = useState(null);

  // Bộ lọc cho danh sách bài thi (Level 1)
  const [searchSession, setSearchSession] = useState('');

  // Bộ lọc cho danh sách sinh viên (Level 2)
  const [searchStudent, setSearchStudent] = useState('');
  const [selectedClass, setSelectedClass] = useState('all');
  const [selectedScoreRank, setSelectedScoreRank] = useState('all');
  const [selectedIds, setSelectedIds] = useState([]);
  const [toastMessage, setToastMessage] = useState('');

  // Tải danh sách kỳ thi / bài thi thật từ API kết quả
  useEffect(() => {
    let active = true;
    setIsLoadingSessions(true);
    resultService
      .getSessionSummaries()
      .then((res) => {
        if (!active || !Array.isArray(res?.data)) return;
        const mapped = res.data.map((ses) => {
          const startDate = ses.start_time ? new Date(ses.start_time) : null;
          const endDate = ses.end_time ? new Date(ses.end_time) : null;
          return {
            id: ses.id,
            sessionCode: ses.room || `CA-${ses.id}`,
            title: ses.title,
            examTitle: ses.exam?.title || ses.title,
            subjectName: ses.exam?.subject_name || 'Chưa phân môn',
            room: ses.room || 'Phòng trực tuyến',
            department: ses.department || '',
            status: ses.status,
            date: startDate && !Number.isNaN(startDate.getTime()) ? startDate.toLocaleDateString('vi-VN') : 'Hôm nay',
            timeWindow:
              startDate && endDate && !Number.isNaN(startDate.getTime()) && !Number.isNaN(endDate.getTime())
                ? `${startDate.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' })} - ${endDate.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' })}`
                : `${ses.duration || 45} phút`,
            duration: `${ses.duration || 45} phút`,
            questionsCount: ses.exam?.total_questions ?? 0,
            totalStudents: ses.stats?.total_attempts ?? 0,
            submittedCount: ses.stats?.submitted_count ?? 0,
            gpa: ses.stats?.avg_score ?? 0,
            passRate: `${ses.stats?.pass_rate ?? 0}%`,
            maxScore: ses.stats?.max_score ?? 0,
            submissions: [],
            isFromApi: true,
          };
        });
        setSessions(mapped);

        if (initialSessionId) {
          const targetSes = mapped.find((s) => Number(s.id) === Number(initialSessionId));
          if (targetSes) {
            setSelectedSession(targetSes);
          }
        }
      })
      .catch((err) => {
        if (active) {
          setToastMessage(getApiErrorMessage(err, 'Không thể tải danh sách kết quả bài thi.'));
        }
      })
      .finally(() => {
        if (active) setIsLoadingSessions(false);
      });
    return () => {
      active = false;
    };
  }, [initialSessionId]);

  // Xem chi tiết bài làm của 1 sinh viên từ API thật GET /api/v1/teacher/results/{id}
  const handleViewDetail = useCallback(async (submission) => {
    setIsLoadingDetail(true);
    setViewingStudent({
      ...submission,
      questions: [],
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });

    try {
      const res = await resultService.getResultDetail(submission.id);
      const detail = res?.data;
      if (!detail) return;

      const OPTION_KEYS = ['A', 'B', 'C', 'D'];
      const mappedQuestions = Array.isArray(detail.questions)
        ? detail.questions.map((q, idx) => {
            const state = q.state === 'correct' ? 'correct' : q.state === 'wrong' ? 'wrong' : 'skip';
            const earned = Number(q.score_earned ?? 0).toFixed(2);
            const maxPts = Number(q.score ?? 1).toFixed(2);
            return {
              id: q.order || idx + 1,
              status: state,
              title: q.content || '',
              mathSnippet: '',
              points: state === 'correct' ? `+${earned} ĐIỂM` : `0.00 / ${maxPts} ĐIỂM`,
              options: (q.answers || []).map((ans, i) => ({
                key: OPTION_KEYS[i] || String(i + 1),
                text: ans.content,
                isChosen: Number(ans.id) === Number(q.selected_answer_id),
                isCorrect: Boolean(ans.is_correct),
              })),
              solution: q.explanation || '',
            };
          })
        : [];

      const summary = detail.summary || {};
      const apiResult = detail.result || {};
      setViewingStudent((prev) =>
        prev && prev.id === submission.id
          ? {
              ...prev,
              status: apiResult.status || prev.status,
              rawScore: apiResult.raw_score !== null && apiResult.raw_score !== undefined ? Number(apiResult.raw_score) : prev.rawScore,
              penaltyPercent: Number(apiResult.penalty_percent ?? prev.penaltyPercent ?? 0),
              violationCount: Number(apiResult.violation_count ?? prev.violationCount ?? 0),
              score: apiResult.score !== null && apiResult.score !== undefined ? Number(apiResult.score) : prev.score,
              correctCount: summary.correct_count ?? prev.correctCount,
              wrongCount: summary.wrong_count ?? prev.wrongCount,
              skipCount: summary.skipped_count ?? prev.skipCount,
              totalQuestions: summary.total_questions ?? mappedQuestions.length ?? prev.totalQuestions,
              questions: mappedQuestions,
            }
          : prev
      );
    } catch (error) {
      setToastMessage(getApiErrorMessage(error, 'Không thể tải chi tiết bài làm của thí sinh.'));
    } finally {
      setIsLoadingDetail(false);
    }
  }, []);

  // Tải danh sách bài làm chi tiết khi chọn 1 ca thi thật
  useEffect(() => {
    if (!selectedSession?.isFromApi) return;
    let active = true;
    setIsLoadingResults(true);
    resultService
      .getSessionResults(selectedSession.id)
      .then((res) => {
        if (!active || !Array.isArray(res?.data)) return;
        const mappedSubs = res.data.map((r) => {
          const scoreVal = r.score !== null && r.score !== undefined ? Number(r.score) : 0;
          const totalQ = Number(r.total_questions ?? selectedSession.questionsCount ?? 0);
          const correctC = Number(r.correct_count ?? 0);
          const wrongC = Number(r.wrong_count ?? 0);
          const skipC = Math.max(0, totalQ - correctC - wrongC);

          return {
            id: r.id,
            studentName: r.student?.name || `Thí sinh #${r.user_id}`,
            studentMssv: r.student?.student_code || `SV-${r.user_id}`,
            className: r.student?.class_room || 'Chưa phân lớp',
            submittedAt: r.submitted_at
              ? new Date(r.submitted_at).toLocaleString('vi-VN')
              : 'Đang làm bài',
            durationSpent: formatDurationSeconds(r.duration_spent_seconds),
            correctCount: correctC,
            wrongCount: wrongC,
            skipCount: skipC,
            totalQuestions: totalQ,
            rawScore: r.raw_score !== null && r.raw_score !== undefined ? Number(r.raw_score) : null,
            penaltyPercent: Number(r.penalty_percent ?? 0),
            score: scoreVal,
            rank: computeRank(r.score, r.status),
            violationCount: Number(r.violation_count ?? 0),
            status: r.status,
          };
        });

        setSelectedSession((prev) =>
          prev && prev.id === selectedSession.id ? { ...prev, submissions: mappedSubs } : prev
        );

        if (initialResultId && !handledDeepLinkResultRef.current) {
          const targetSub = mappedSubs.find((sub) => Number(sub.id) === Number(initialResultId));
          if (targetSub) {
            handledDeepLinkResultRef.current = true;
            handleViewDetail(targetSub);
          }
        }
      })
      .catch((err) => {
        if (active) {
          setToastMessage(getApiErrorMessage(err, 'Không thể tải danh sách bài làm của kỳ thi.'));
        }
      })
      .finally(() => {
        if (active) setIsLoadingResults(false);
      });
    return () => {
      active = false;
    };
  }, [selectedSession?.id, selectedSession?.isFromApi, selectedSession?.questionsCount, initialResultId, handleViewDetail]);

  // Lọc danh sách kỳ thi kết thúc (Level 1)
  const filteredSessions = useMemo(() => {
    return sessions.filter((ses) => {
      if (searchSession.trim()) {
        const q = searchSession.toLowerCase();
        const matchTitle = ses.title.toLowerCase().includes(q);
        const matchSubject = (ses.subjectName || '').toLowerCase().includes(q);
        const matchCode = ses.sessionCode.toLowerCase().includes(q);
        const matchRoom = ses.room.toLowerCase().includes(q);
        if (!matchTitle && !matchSubject && !matchCode && !matchRoom) return false;
      }
      return true;
    });
  }, [sessions, searchSession]);

  // Danh sách sinh viên thuộc kỳ thi đang chọn (Level 2)
  const currentSubmissions = useMemo(() => {
    if (!selectedSession) return [];
    return selectedSession.submissions || [];
  }, [selectedSession]);

  // Các lớp học độc nhất trong kỳ thi đang chọn
  const availableClasses = useMemo(() => {
    const setClasses = new Set(currentSubmissions.map(s => s.className));
    return Array.from(setClasses);
  }, [currentSubmissions]);

  // Lọc sinh viên trong kỳ thi đang chọn (Level 2)
  const filteredSubmissions = useMemo(() => {
    return currentSubmissions.filter((item) => {
      if (searchStudent.trim()) {
        const query = searchStudent.toLowerCase();
        const matchName = item.studentName.toLowerCase().includes(query);
        const matchMssv = item.studentMssv.toLowerCase().includes(query);
        if (!matchName && !matchMssv) return false;
      }
      if (selectedClass !== 'all' && item.className !== selectedClass) {
        return false;
      }
      if (selectedScoreRank !== 'all') {
        if (selectedScoreRank === 'excellent' && item.score < 9.0) return false;
        if (selectedScoreRank === 'good' && (item.score < 8.0 || item.score >= 9.0)) return false;
        if (selectedScoreRank === 'average' && (item.score < 5.0 || item.score >= 8.0)) return false;
        if (selectedScoreRank === 'failed' && item.score >= 5.0) return false;
      }
      return true;
    });
  }, [currentSubmissions, searchStudent, selectedClass, selectedScoreRank]);

  // Thống kê KPI của riêng kỳ thi đang chọn
  const examStats = useMemo(() => {
    const total = filteredSubmissions.length;
    if (total === 0) {
      return { total: 0, gpa: '0.0', passRate: '0%', maxScore: '0.0' };
    }
    const sum = filteredSubmissions.reduce((acc, curr) => acc + curr.score, 0);
    const gpa = (sum / total).toFixed(2);
    const passCount = filteredSubmissions.filter(i => i.score >= 5.0).length;
    const passRate = `${Math.round((passCount / total) * 100)}%`;
    const maxScore = Math.max(...filteredSubmissions.map(i => i.score)).toFixed(1);

    return { total, gpa, passRate, maxScore };
  }, [filteredSubmissions]);

  // Xử lý Checkbox chọn hàng
  const handleSelectAll = (e) => {
    if (e.target.checked) {
      setSelectedIds(filteredSubmissions.map(s => s.id));
    } else {
      setSelectedIds([]);
    }
  };

  const handleSelectRow = (id) => {
    if (selectedIds.includes(id)) {
      setSelectedIds(selectedIds.filter(item => item !== id));
    } else {
      setSelectedIds([...selectedIds, id]);
    }
  };

  // Xem chi tiết bài làm của 1 sinh viên từ API thật GET /api/v1/teacher/results/{id}
  // (Đã định nghĩa bằng useCallback phía trên)

  // Reset bộ lọc sinh viên
  const handleResetStudentFilter = () => {
    setSearchStudent('');
    setSelectedClass('all');
    setSelectedScoreRank('all');
  };

  // Xuất file Excel thật (2 sheet: Bảng điểm + Nhật ký vi phạm chống gian lận)
  const handleExportExcel = async (targetSession = selectedSession) => {
    if (!targetSession?.id) {
      setToastMessage('Vui lòng chọn một kỳ thi để xuất báo cáo Excel!');
      setTimeout(() => setToastMessage(''), 3000);
      return;
    }

    try {
      setToastMessage('Đang tạo file báo cáo Excel (Bảng điểm + Nhật ký vi phạm)...');
      const fileName = await resultService.exportSessionExcel(targetSession.id);
      setToastMessage(`Đã xuất báo cáo Excel thành công: ${fileName}`);
      setTimeout(() => setToastMessage(''), 3500);
    } catch (error) {
      setToastMessage(getApiErrorMessage(error, 'Không thể xuất file báo cáo Excel.'));
      setTimeout(() => setToastMessage(''), 3500);
    }
  };

  // Helper trả về style pill của điểm số
  const getScorePillClass = (score) => {
    if (score >= 9.0) return 'excellent';
    if (score >= 8.0) return 'good';
    if (score >= 5.0) return 'average';
    return 'failed';
  };

  // LEVEL 3: MÀN HÌNH KẾ THỪA KẾT QUẢ BÀI THI CỦA SINH VIÊN (EXAM RESULT PAGE)
  if (viewingStudent) {
    const studentExamData = {
      isBackendResult: true,
      title: selectedSession ? selectedSession.title : 'Chi tiết bài làm thí sinh',
      roomCode: selectedSession ? selectedSession.room : 'Trực tuyến',
      candidateName: viewingStudent.studentName,
      candidateSBD: viewingStudent.studentMssv,
      submitTime: viewingStudent.submittedAt,
      durationTotal: selectedSession ? selectedSession.duration : '45 phút',
      timeSpent: viewingStudent.durationSpent || 'Chưa ghi nhận',
      status: viewingStudent.status || 'submitted',
      rawScore: viewingStudent.rawScore !== null && viewingStudent.rawScore !== undefined ? Number(viewingStudent.rawScore).toFixed(2) : null,
      penaltyPercent: Number(viewingStudent.penaltyPercent ?? 0),
      violationCount: Number(viewingStudent.violationCount ?? 0),
      totalScore: Number(viewingStudent.score ?? 0).toFixed(1),
      maxScore: '10',
      correctCount: viewingStudent.correctCount,
      wrongCount: viewingStudent.wrongCount,
      skipCount: viewingStudent.skipCount !== undefined ? viewingStudent.skipCount : Math.max(0, (viewingStudent.totalQuestions || 0) - viewingStudent.correctCount - viewingStudent.wrongCount),
      totalQuestions: viewingStudent.totalQuestions || 0,
      allowReviewQuestions: true,
      allowReviewSolutions: true,
      questions: viewingStudent.questions || [],
    };

    return (
      <div className="tr-page-container" style={{ padding: '24px 28px 40px' }}>
        {/* Breadcrumb cấp 3 điều hướng tiện lợi & Nút quay lại */}
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px', flexWrap: 'wrap', gap: '12px' }}>
          <nav className="tr-breadcrumb-nav" style={{ margin: 0 }}>
            <Link to="/teacher/dashboard" className="tr-breadcrumb-link">Trang chủ</Link>
            <span className="tr-breadcrumb-sep">/</span>
            <span>Chấm thi</span>
            <span className="tr-breadcrumb-sep">/</span>
            <span
              className="tr-breadcrumb-link"
              style={{ cursor: 'pointer' }}
              onClick={() => {
                setViewingStudent(null);
                setSelectedSession(null);
                window.scrollTo({ top: 0, behavior: 'smooth' });
              }}
            >
              Kỳ thi đã kết thúc
            </span>
            <span className="tr-breadcrumb-sep">/</span>
            <span
              className="tr-breadcrumb-link"
              style={{ cursor: 'pointer' }}
              onClick={() => {
                setViewingStudent(null);
                window.scrollTo({ top: 0, behavior: 'smooth' });
              }}
            >
              {selectedSession?.title || 'Danh sách sinh viên'}
            </span>
            <span className="tr-breadcrumb-sep">/</span>
            <span className="tr-breadcrumb-current">
              Bài làm: {viewingStudent.studentName} ({viewingStudent.studentMssv})
            </span>
          </nav>

          <button
            type="button"
            onClick={() => {
              setViewingStudent(null);
              window.scrollTo({ top: 0, behavior: 'smooth' });
            }}
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '7px 16px',
              background: '#FFFFFF',
              border: '1px solid #CBD5E1',
              borderRadius: '6px',
              fontSize: '13px',
              fontWeight: 600,
              color: '#334155',
              cursor: 'pointer',
              transition: 'all 0.15s ease'
            }}
          >
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Quay lại danh sách thí sinh</span>
          </button>
        </div>

        {/* Kế thừa màn hình kết quả sinh viên */}
        <div style={{ marginTop: '8px' }}>
          {isLoadingDetail && studentExamData.questions.length === 0 ? (
            <div style={{ padding: '48px', textAlign: 'center', background: '#FFFFFF', borderRadius: '12px', border: '1px solid #E2E8F0', color: '#475569' }}>
              Đang tải chi tiết từng câu trả lời và nhật ký chấm điểm của thí sinh...
            </div>
          ) : (
            <ExamResultPage
              exam={studentExamData}
              onBack={() => {
                setViewingStudent(null);
                window.scrollTo({ top: 0, behavior: 'smooth' });
              }}
              isTeacherView={true}
            />
          )}
        </div>
      </div>
    );
  }

  return (
    <div className="tr-page-container">
      {/* Toast thông báo */}
      {toastMessage && (
        <div style={{
          position: 'fixed',
          top: '20px',
          right: '24px',
          background: '#0051D5',
          color: '#FFFFFF',
          padding: '12px 20px',
          borderRadius: '8px',
          boxShadow: '0 8px 24px rgba(0, 81, 213, 0.3)',
          zIndex: 10000,
          fontWeight: 600,
          fontSize: '13.5px',
          display: 'flex',
          alignItems: 'center',
          gap: '8px'
        }}>
          <IconCheck width={16} height={16} color="#FFFFFF" />
          {toastMessage}
        </div>
      )}

      {/* 1. Breadcrumbs */}
      <nav className="tr-breadcrumb-nav">
        <Link to="/teacher/dashboard" className="tr-breadcrumb-link">Trang chủ</Link>
        <span className="tr-breadcrumb-sep">/</span>
        <span>Chấm thi</span>
        <span className="tr-breadcrumb-sep">/</span>
        {selectedSession ? (
          <>
            <span
              className="tr-breadcrumb-link"
              style={{ cursor: 'pointer' }}
              onClick={() => setSelectedSession(null)}
            >
              Kết quả bài làm
            </span>
            <span className="tr-breadcrumb-sep">/</span>
            <span className="tr-breadcrumb-current">{selectedSession.title}</span>
          </>
        ) : (
          <span className="tr-breadcrumb-current">Kết quả bài làm theo kỳ thi</span>
        )}
      </nav>

      {/* =========================================================================
          VIEW 1: DANH SÁCH CÁC KỲ THI ĐÃ KẾT THÚC (HIỂN THỊ ĐẦU TIÊN)
          ========================================================================= */}
      {!selectedSession && (
        <>
          {/* Header Banner */}
          <div className="tr-header-banner">
            <div className="tr-header-left">
              <span className="tr-header-badge">Chấm thi tự động & Tổng hợp</span>
              <h1 className="tr-header-title">Danh sách các kỳ thi đã kết thúc</h1>
              <p className="tr-header-desc">
                Chọn một kỳ thi đã kết thúc dưới đây để xem chi tiết danh sách sinh viên đã nộp bài, phổ điểm và tải bảng điểm.
              </p>
            </div>
          </div>

          {/* Search Toolbar cho kỳ thi */}
          <div className="tr-filter-toolbar">
            <div className="tr-search-box" style={{ maxWidth: '420px' }}>
              <IconSearch width={16} height={16} color="#64748B" />
              <input
                type="text"
                className="tr-search-input"
                placeholder="Tìm kiếm kỳ thi theo tên môn học..."
                value={searchSession}
                onChange={(e) => setSearchSession(e.target.value)}
              />
            </div>

            {searchSession && (
              <button
                className="tr-btn-reset"
                onClick={() => setSearchSession('')}
              >
                Xóa tìm kiếm
              </button>
            )}
          </div>

          {/* Bảng danh sách các kỳ thi đã kết thúc */}
          <div className="tr-table-wrapper" style={{ marginTop: '16px' }}>
            <table className="tr-table">
              <thead>
                <tr>
                  <th style={{ width: '50px', textAlign: 'center' }}>STT</th>
                  <th>Tên kỳ thi</th>
                  <th>Môn thi</th>
                  <th>Ngày thi</th>
                  <th style={{ textAlign: 'center' }}>Số thí sinh thi</th>
                  <th style={{ textAlign: 'center' }}>Điểm trung bình</th>
                  <th style={{ textAlign: 'center', width: '140px' }}>Hành động</th>
                </tr>
              </thead>
              <tbody>
                {isLoadingSessions ? (
                  <tr>
                    <td colSpan={7} style={{ textAlign: 'center', padding: '48px 16px', color: '#64748B' }}>
                      Đang tải danh sách kết quả bài thi từ máy chủ...
                    </td>
                  </tr>
                ) : filteredSessions.length === 0 ? (
                  <tr>
                    <td colSpan={7} style={{ textAlign: 'center', padding: '48px 16px', color: '#64748B' }}>
                      <div style={{ fontSize: '15px', fontWeight: 600, color: '#334155' }}>
                        Không tìm thấy kỳ thi đã kết thúc nào
                      </div>
                      <div style={{ fontSize: '13px', marginTop: '4px' }}>
                        Vui lòng thử tìm kiếm với từ khóa khác.
                      </div>
                    </td>
                  </tr>
                ) : (
                  filteredSessions.map((ses, index) => (
                    <tr
                      key={ses.id}
                      style={{ cursor: 'pointer' }}
                      onClick={() => {
                        setSelectedSession(ses);
                        setSelectedClass('all');
                        setSelectedScoreRank('all');
                        setSearchStudent('');
                        setSelectedIds([]);
                      }}
                    >
                      <td style={{ textAlign: 'center', color: '#64748B', fontWeight: 600 }}>
                        #{index + 1}
                      </td>
                      <td>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
                          <span style={{ fontWeight: 700, color: '#0051D5', fontSize: '14px' }}>
                            {ses.title}
                          </span>
                          <span style={{ fontSize: '12px', color: '#64748B' }}>
                            Thời lượng: {ses.duration} ({ses.questionsCount} câu hỏi)
                          </span>
                        </div>
                      </td>
                      <td>
                        <span style={{ fontWeight: 600, color: '#0B1C30', fontSize: '13.5px' }}>
                          {ses.subjectName}
                        </span>
                      </td>
                      <td>
                        <span className="tr-time-text">
                          {ses.date}
                        </span>
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <span style={{ fontWeight: 600, fontSize: '13.5px', color: '#334155' }}>
                          {ses.totalStudents} thí sinh
                        </span>
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <span style={{ fontWeight: 600, fontSize: '13.5px', color: '#0B1C30' }}>
                          {ses.gpa}
                        </span>
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <div style={{ display: 'inline-flex', gap: '6px', alignItems: 'center' }}>
                          <button
                            type="button"
                            className="tr-btn-detail"
                            onClick={(e) => {
                              e.stopPropagation();
                              setSelectedSession(ses);
                              setSelectedClass('all');
                              setSelectedScoreRank('all');
                              setSearchStudent('');
                              setSelectedIds([]);
                            }}
                          >
                            <IconEye width={14} height={14} color="currentColor" />
                            <span>Xem điểm</span>
                          </button>
                          <button
                            type="button"
                            className="tr-btn-detail"
                            style={{ background: '#ECFDF5', color: '#059669', borderColor: '#A7F3D0' }}
                            onClick={(e) => {
                              e.stopPropagation();
                              handleExportExcel(ses);
                            }}
                            title="Xuất danh sách kết quả ca thi ra Excel"
                          >
                            <IconExcel width={14} height={14} color="currentColor" />
                            <span>Excel</span>
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </>
      )}

      {/* =========================================================================
          VIEW 2: DANH SÁCH SINH VIÊN ĐÃ LÀM BÀI CỦA KỲ THI ĐƯỢC CHỌN
          ========================================================================= */}
      {selectedSession && (
        <>
          {/* Nút quay lại danh sách kỳ thi */}
          <button
            type="button"
            className="tr-back-btn"
            onClick={() => setSelectedSession(null)}
          >
            ← Quay lại danh sách kỳ thi đã kết thúc
          </button>

          {/* Header Banner Kỳ thi đang chọn */}
          <div className="tr-header-banner">
            <div className="tr-header-left">
              <span className="tr-header-badge" style={{ background: '#ECFDF5', color: '#059669' }}>
                Kỳ thi đã kết thúc • {selectedSession.sessionCode}
              </span>
              <h1 className="tr-header-title">{selectedSession.title}</h1>
              <p className="tr-header-desc">
                Phòng thi: <strong>{selectedSession.room}</strong> | Ngày thi: <strong>{selectedSession.date}</strong> | Thời lượng: <strong>{selectedSession.duration}</strong> ({selectedSession.questionsCount} câu hỏi)
                {selectedSession.department ? <> | Khoa: <strong>{selectedSession.department}</strong></> : null}
              </p>
            </div>

            <div className="tr-header-actions">
              <button className="tr-btn-export" onClick={() => handleExportExcel(selectedSession)}>
                <IconExcel width={16} height={16} color="#FFFFFF" />
                Xuất file Excel
              </button>
            </div>
          </div>

          {/* 4 Thẻ KPI của riêng kỳ thi này */}
          <div className="tr-kpi-grid">
            <div className="tr-kpi-card">
              <div className="tr-kpi-icon-box" style={{ background: '#EFF6FF', color: '#0051D5' }}>
                <IconFileText width={22} height={22} color="#0051D5" />
              </div>
              <div className="tr-kpi-info">
                <span className="tr-kpi-value">{examStats.total} bài</span>
                <span className="tr-kpi-label">Tổng bài thi đã nộp</span>
              </div>
            </div>

            <div className="tr-kpi-card">
              <div className="tr-kpi-icon-box" style={{ background: '#F5F3FF', color: '#7C3AED' }}>
                <IconTrendUp width={22} height={22} color="#7C3AED" />
              </div>
              <div className="tr-kpi-info">
                <span className="tr-kpi-value">{examStats.gpa}</span>
                <span className="tr-kpi-label">Điểm trung bình (GPA)</span>
              </div>
            </div>

            <div className="tr-kpi-card">
              <div className="tr-kpi-icon-box" style={{ background: '#ECFDF5', color: '#059669' }}>
                <IconCheck width={22} height={22} color="#059669" />
              </div>
              <div className="tr-kpi-info">
                <span className="tr-kpi-value">{examStats.passRate}</span>
                <span className="tr-kpi-label">Tỷ lệ đạt chuẩn (≥ 5.0)</span>
              </div>
            </div>

            <div className="tr-kpi-card">
              <div className="tr-kpi-icon-box" style={{ background: '#FFFBEB', color: '#D97706' }}>
                <IconSparkles width={22} height={22} color="#D97706" />
              </div>
              <div className="tr-kpi-info">
                <span className="tr-kpi-value">{examStats.maxScore}</span>
                <span className="tr-kpi-label">Điểm cao nhất</span>
              </div>
            </div>
          </div>

          {/* Filter Toolbar cho sinh viên */}
          <div className="tr-filter-toolbar">
            <div className="tr-search-box">
              <IconSearch width={16} height={16} color="#64748B" />
              <input
                type="text"
                className="tr-search-input"
                placeholder="Tìm kiếm theo tên sinh viên hoặc MSSV..."
                value={searchStudent}
                onChange={(e) => setSearchStudent(e.target.value)}
              />
            </div>

            <div className="tr-filter-groups">
              {/* Lọc theo lớp */}
              <select
                className="tr-filter-select"
                value={selectedClass}
                onChange={(e) => setSelectedClass(e.target.value)}
              >
                <option value="all">Tất cả lớp học</option>
                {availableClasses.map(cls => (
                  <option key={cls} value={cls}>Lớp {cls}</option>
                ))}
              </select>

              {/* Lọc theo mức điểm */}
              <select
                className="tr-filter-select"
                value={selectedScoreRank}
                onChange={(e) => setSelectedScoreRank(e.target.value)}
              >
                <option value="all">Tất cả phổ điểm</option>
                <option value="excellent">Xuất sắc (≥ 9.0)</option>
                <option value="good">Giỏi (8.0 - 8.9)</option>
                <option value="average">Khá & TB (5.0 - 7.9)</option>
                <option value="failed">Chưa đạt (&lt; 5.0)</option>
              </select>

              {/* Nút reset bộ lọc */}
              {(searchStudent || selectedClass !== 'all' || selectedScoreRank !== 'all') && (
                <button className="tr-btn-reset" onClick={handleResetStudentFilter}>
                  Xóa bộ lọc
                </button>
              )}
            </div>
          </div>

          {/* Bảng danh sách sinh viên */}
          <div className="tr-table-wrapper">
            <table className="tr-table">
              <thead>
                <tr>
                  <th style={{ width: '40px', textAlign: 'center' }}>
                    <input
                      type="checkbox"
                      checked={selectedIds.length === filteredSubmissions.length && filteredSubmissions.length > 0}
                      onChange={handleSelectAll}
                    />
                  </th>
                  <th>Thí sinh</th>
                  <th>Lớp</th>
                  <th>Thời gian nộp bài</th>
                  <th>Thời gian làm bài</th>
                  <th style={{ textAlign: 'center' }}>Số câu đúng</th>
                  <th style={{ textAlign: 'center' }}>Điểm số</th>
                  <th>Xếp loại</th>
                  <th style={{ textAlign: 'center', width: '130px' }}>Hành động</th>
                </tr>
              </thead>
              <tbody>
                {isLoadingResults ? (
                  <tr>
                    <td colSpan={9} style={{ textAlign: 'center', padding: '48px 16px', color: '#64748B' }}>
                      Đang tải danh sách bài làm của thí sinh...
                    </td>
                  </tr>
                ) : filteredSubmissions.length === 0 ? (
                  <tr>
                    <td colSpan={9} style={{ textAlign: 'center', padding: '48px 16px', color: '#64748B' }}>
                      <div style={{ fontSize: '15px', fontWeight: 600, color: '#334155' }}>
                        Không tìm thấy bài làm nào của sinh viên phù hợp
                      </div>
                      <div style={{ fontSize: '13px', marginTop: '4px' }}>
                        Vui lòng thử điều chỉnh lại từ khóa hoặc các tiêu chí bộ lọc phía trên.
                      </div>
                    </td>
                  </tr>
                ) : (
                  filteredSubmissions.map((sub) => {
                    const scoreClass = getScorePillClass(sub.score);
                    const isChecked = selectedIds.includes(sub.id);

                    return (
                      <tr key={sub.id} style={{ background: isChecked ? '#F8FAFF' : undefined }}>
                        <td style={{ textAlign: 'center' }}>
                          <input
                            type="checkbox"
                            checked={isChecked}
                            onChange={() => handleSelectRow(sub.id)}
                          />
                        </td>
                        <td>
                          <div className="tr-candidate-cell">
                            <div className="tr-candidate-avatar">
                              {sub.studentName.split(' ').pop().charAt(0)}
                            </div>
                            <div className="tr-candidate-meta">
                              <span
                                className="tr-candidate-name"
                                onClick={() => handleViewDetail(sub)}
                              >
                                {sub.studentName}
                              </span>
                              <span className="tr-candidate-mssv">{sub.studentMssv}</span>
                            </div>
                          </div>
                        </td>
                        <td>
                          <span className="tr-class-badge">
                            {sub.violationCount > 0 ? `⚠️ VP ${sub.violationCount} (-${sub.penaltyPercent}%)` : sub.className}
                          </span>
                        </td>
                        <td>
                          <span className="tr-time-text">{sub.submittedAt}</span>
                        </td>
                        <td>
                          <span style={{ fontSize: '13px', color: '#475569', fontWeight: 500 }}>
                            {sub.durationSpent}
                          </span>
                        </td>
                        <td style={{ textAlign: 'center' }}>
                          <span className="tr-score-text">
                            <strong>{sub.correctCount}</strong>/{sub.totalQuestions}
                          </span>
                        </td>
                        <td style={{ textAlign: 'center' }}>
                          <span style={{ fontWeight: 600, fontSize: '13.5px', color: '#0B1C30' }}>
                            {sub.score.toFixed(1)}
                          </span>
                        </td>
                        <td>
                          <span className={`tr-rank-badge ${scoreClass}`}>
                            {sub.rank}
                          </span>
                        </td>
                        <td style={{ textAlign: 'center' }}>
                          <button
                            type="button"
                            className="tr-btn-detail"
                            onClick={() => handleViewDetail(sub)}
                            title="Xem chi tiết bài thi"
                          >
                            <IconEye width={14} height={14} color="currentColor" />
                            <span>Xem bài</span>
                          </button>
                        </td>
                      </tr>
                    );
                  })
                )}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
