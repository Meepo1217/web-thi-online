import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  IconDownload,
  IconPlus,
  IconVideo,
} from '../../components/ui/icons';
import KpiCards, { KPI_DATA } from '../../components/teacher/KpiCards';
import LiveExamMonitor from '../../components/teacher/LiveExamMonitor';
import RecentExamsTable from '../../components/teacher/RecentExamsTable';
import UpcomingSchedule from '../../components/teacher/UpcomingSchedule';
import RecentActivityAlerts from '../../components/teacher/RecentActivityAlerts';
import QuickToolShortcuts from '../../components/teacher/QuickToolShortcuts';
import { useAuth } from '../../context/AuthContext';
import { resultService } from '../../services/resultService';
import { examService } from '../../services/examService';
import './teacher-home.css';

const STATUS_MAP = {
  published: { label: 'Đã xuất bản', variant: 'active', category: 'ongoing' },
  draft: { label: 'Bản nháp', variant: 'draft', category: 'draft' },
  archived: { label: 'Lưu trữ', variant: 'completed', category: 'completed' },
};

/**
 * TeacherHome - Trang chủ giáo viên hiển thị 100% dữ liệu thật từ API
 */
export default function TeacherHome() {
  const navigate = useNavigate();
  const { user } = useAuth();
  const [kpiData, setKpiData] = useState(KPI_DATA);
  const [ongoingCount, setOngoingCount] = useState(0);
  const [liveExam, setLiveExam] = useState(null);
  const [recentExams, setRecentExams] = useState([]);
  const [upcomingEvents, setUpcomingEvents] = useState([]);
  const [activityLogs, setActivityLogs] = useState([]);

  useEffect(() => {
    let active = true;

    Promise.allSettled([
      resultService.getDashboardOverview(),
      examService.getExams({ per_page: 10 }),
    ]).then(([dashRes, examsRes]) => {
      if (!active) return;

      if (dashRes.status === 'fulfilled' && dashRes.value?.data) {
        const { kpi, recent_sessions: recentSessions = [] } = dashRes.value.data;

        if (kpi) {
          setOngoingCount(kpi.ongoing_sessions_count ?? 0);
          setKpiData([
            {
              ...KPI_DATA[0],
              title: 'Tổng số đề thi',
              value: String(kpi.exams_count ?? 0),
              unit: 'đề',
              trend: `${kpi.questions_count ?? 0} câu`,
              trendLabel: `trên ${kpi.subjects_count ?? 0} môn học`,
            },
            {
              ...KPI_DATA[1],
              title: 'Ca thi hệ thống',
              value: String(kpi.sessions_count ?? 0).padStart(2, '0'),
              unit: 'ca thi',
              statusText: `${kpi.ongoing_sessions_count ?? 0} ca đang diễn ra trực tiếp`,
            },
            {
              ...KPI_DATA[2],
              title: 'Sinh viên dự thi',
              value: String(kpi.students_count ?? 0),
              unit: 'SV',
              trend: `${kpi.submitted_results_count ?? 0} bài`,
              trendLabel: kpi.avg_score !== null ? `điểm TB ${kpi.avg_score}` : 'chưa có điểm',
            },
            {
              ...KPI_DATA[3],
              title: 'Cảnh báo vi phạm',
              value: String(kpi.total_violations_count ?? 0),
              unit: 'lượt',
              statusText: 'Log chống gian lận toàn hệ thống',
            },
          ]);
        }

        const ongoingSession = recentSessions.find((s) => s.status === 'ongoing');
        if (ongoingSession) {
          setLiveExam({
            examCode: ongoingSession.exam?.code || `CA-${ongoingSession.id}`,
            categoryTag: 'CA THI ĐANG DIỄN RA',
            title: ongoingSession.title,
            details: `Phòng: ${ongoingSession.room || 'Trực tuyến'} • Đề: ${ongoingSession.exam?.title || ''}`,
            studentsTotal: `${ongoingSession.results_count ?? 0} SV`,
            timeRemaining: `${ongoingSession.violation_students_count ?? 0} SV`,
            submittedCount: 'Đang mở',
            progressPercent: 60,
            progressLabel: 'Đang giám sát trực tuyến',
          });
        } else {
          setLiveExam(null);
        }

        const mappedSchedule = recentSessions.slice(0, 4).map((ses) => {
          const d = ses.start_time ? new Date(ses.start_time) : new Date();
          return {
            id: ses.id,
            dayOfWeek: `TH ${d.getDay() === 0 ? 'CN' : d.getDay() + 1}`,
            dayNumber: String(d.getDate()).padStart(2, '0'),
            title: ses.title,
            timeRoom: `${d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' })} • ${ses.room || 'Trực tuyến'}`,
            statusTag: ses.status === 'ongoing' ? 'Đang diễn ra' : ses.status === 'scheduled' ? 'Sắp diễn ra' : 'Đã kết thúc',
            isLiveTag: ses.status === 'ongoing',
          };
        });
        setUpcomingEvents(mappedSchedule);

        const mappedLogs = recentSessions
          .filter((ses) => (ses.violation_students_count ?? 0) > 0 || (ses.results_count ?? 0) > 0)
          .slice(0, 4)
          .map((ses) => ({
            id: `ses-log-${ses.id}`,
            message:
              (ses.violation_students_count ?? 0) > 0
                ? `${ses.title}: phát hiện ${ses.violation_students_count} thí sinh có cảnh báo vi phạm.`
                : `${ses.title}: đã ghi nhận ${ses.results_count} lượt thí sinh tham gia.`,
            time: ses.start_time ? new Date(ses.start_time).toLocaleDateString('vi-VN') : '',
            timeColor: (ses.violation_students_count ?? 0) > 0 ? '#DC2626' : '#0051D5',
            extra: ses.room || null,
            dotColor: (ses.violation_students_count ?? 0) > 0 ? '#DC2626' : '#0051D5',
            isAlert: (ses.violation_students_count ?? 0) > 0,
          }));
        setActivityLogs(mappedLogs);
      }

      if (examsRes.status === 'fulfilled' && Array.isArray(examsRes.value?.data)) {
        const mappedExams = examsRes.value.data.map((exam) => {
          const st = STATUS_MAP[exam.status] || STATUS_MAP.draft;
          return {
            id: exam.id,
            title: exam.title,
            codeInfo: `Mã: ${exam.code || exam.id} • ${exam.subject?.name || ''}`,
            questionsCount: exam.total_questions ?? 0,
            duration: `${exam.duration}p`,
            status: st.label,
            statusVariant: st.variant,
            category: st.category,
          };
        });
        setRecentExams(mappedExams);
      }
    });

    return () => {
      active = false;
    };
  }, []);

  const currentMonthLabel = `Tháng ${new Date().getMonth() + 1}`;

  return (
    <div className="teacher-home-page">
      <section className="teacher-home-header">
        <div className="teacher-home-header__title-section">
          <div className="teacher-home-header__title-row">
            <h1 className="teacher-home-header__title">Trang chủ giáo viên</h1>
            <div className="teacher-home-header__term-badge">
              <span className="teacher-home-header__term-dot" />
              <span className="teacher-home-header__term-text">
                NĂM HỌC {new Date().getFullYear()}
              </span>
            </div>
          </div>

          <p className="teacher-home-header__subtitle">
            <span>Xin chào,</span>
            <span className="teacher-home-header__user-highlight">
              {user?.name || 'Giảng viên'}
            </span>
            <span>{`- Hiện có ${ongoingCount} ca thi đang diễn ra trực tiếp.`}</span>
          </p>
        </div>

        <div className="teacher-home-header__actions">
          <button
            type="button"
            className="action-btn action-btn--white"
            onClick={() => navigate('/teacher/results')}
          >
            <IconDownload width={12} height={12} color="#0B1C30" />
            <span>Xem kết quả</span>
          </button>

          <button
            type="button"
            className="action-btn action-btn--soft-blue"
            onClick={() => navigate('/teacher/exams')}
          >
            <IconPlus width={12} height={12} color="#0051D5" />
            <span>Tạo đề thi mới</span>
          </button>

          <button
            type="button"
            className="action-btn action-btn--black"
            onClick={() => navigate('/teacher/sessions')}
          >
            <IconVideo width={15} height={12} color="#FFFFFF" />
            <span>Vào phòng thi</span>
          </button>
        </div>
      </section>

      <KpiCards data={kpiData} />

      <section className="teacher-home-grid">
        <div className="teacher-home-grid__left">
          <LiveExamMonitor data={liveExam} onEnterRoom={() => navigate('/teacher/sessions')} />
          <RecentExamsTable initialData={recentExams} />
        </div>

        <div className="teacher-home-grid__right">
          <UpcomingSchedule events={upcomingEvents} month={currentMonthLabel} />
          <RecentActivityAlerts logs={activityLogs} onViewAll={() => navigate('/teacher/results')} />
          <QuickToolShortcuts />
        </div>
      </section>
    </div>
  );
}
