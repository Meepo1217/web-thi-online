import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { dashboardService } from '../../../services/dashboardService';
import './admin-dashboard.css';

const formatNumber = (value) => {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  const number = Number(value);
  return Number.isFinite(number) ? number.toLocaleString('en-US') : '—';
};

const formatAverage = (value) => {
  if (value === null || value === undefined) {
    return '—';
  }

  const number = Number(value);
  return Number.isFinite(number) ? number.toLocaleString('en-US', { maximumFractionDigits: 1 }) : '—';
};

const formatDateTime = (value) => {
  if (!value) {
    return '—';
  }

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '—';
  }

  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Ho_Chi_Minh',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(date).reduce((result, part) => {
    result[part.type] = part.value;
    return result;
  }, {});

  return `${parts.hour}:${parts.minute} ${parts.day}/${parts.month}/${parts.year}`;
};

export default function AdminDashboard() {
  const navigate = useNavigate();
  const [selectedYear, setSelectedYear] = useState(String(new Date().getFullYear()));
  const [dashboardResult, setDashboardResult] = useState(null);
  const [hoveredData, setHoveredData] = useState(null);
  const [toastMessage, setToastMessage] = useState(null);
  const [retryCount, setRetryCount] = useState(0);
  const availableYears = Array.from({ length: 5 }, (_, index) => new Date().getFullYear() - index);

  useEffect(() => {
    const controller = new AbortController();

    dashboardService.getDashboard(selectedYear, controller.signal)
      .then((data) => {
        if (!controller.signal.aborted) {
          setDashboardResult({ year: selectedYear, retryCount, data, error: '' });
          setHoveredData(null);
        }
      })
      .catch((error) => {
        if (!controller.signal.aborted) {
          setDashboardResult({
            year: selectedYear,
            retryCount,
            data: null,
            error: extractApiErrorMessage(error, 'Không thể tải dữ liệu Dashboard.'),
          });
        }
      });

    return () => controller.abort();
  }, [selectedYear, retryCount]);

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => setToastMessage(null), 3000);
  };

  const currentResult = dashboardResult?.year === selectedYear
    && dashboardResult?.retryCount === retryCount
    ? dashboardResult
    : null;
  const dashboardData = currentResult?.data ?? null;
  const errorMessage = currentResult?.error ?? '';
  const isLoading = currentResult === null;
  const kpi = dashboardData?.kpi;
  const topExams = dashboardData?.top_exams ?? dashboardData?.recent_exams ?? [];
  const monthlyVisits = dashboardData?.monthly_visits ?? [];
  const monthlySummary = dashboardData?.monthly_visit_summary;
  const maxMonthlyVisits = Math.max(0, ...monthlyVisits.map((item) => item.count));
  const chartMaximum = Math.max(5, Math.ceil(maxMonthlyVisits / 5) * 5);
  const hasMonthlyActivity = monthlyVisits.some((item) => item.count > 0);
  const chartHeight = 256;
  const chartWidth = 800;
  const barWidth = 28;
  const spacing = chartWidth / Math.max(monthlyVisits.length, 1);
  const gridValues = [0, 1, 2, 3, 4].map((step) => ({
    value: Math.round((chartMaximum * step) / 4),
    y: chartHeight - (chartHeight * step) / 4,
  }));
  const points = monthlyVisits.map((item, idx) => {
    const x = idx * spacing + spacing / 2;
    const y = chartHeight - (item.count / chartMaximum) * chartHeight;
    return { x, y, ...item };
  });

  const polylineStr = points.map((p) => `${p.x},${p.y}`).join(' ');
  const areaPathStr = points.length > 0
    ? `M ${points[0].x},${chartHeight} L ${polylineStr.replace(/ /g, ' L ')} L ${points[points.length - 1].x},${chartHeight} Z`
    : '';
  return (
    <div className="admin-dashboard-container">
      {/* Toast Notification */}
      {toastMessage && (
        <div style={{
          position: 'fixed',
          bottom: '24px',
          right: '24px',
          background: '#0B1C30',
          color: '#FFFFFF',
          padding: '12px 20px',
          borderRadius: '8px',
          boxShadow: '0 8px 24px rgba(0,0,0,0.18)',
          zIndex: 9999,
          fontSize: '13.5px',
          fontWeight: 500,
        }}>
          {toastMessage}
        </div>
      )}

      {errorMessage && (
        <div className="admin-dashboard-state admin-dashboard-state--error" role="alert">
          <span>{errorMessage}</span>
          <button type="button" onClick={() => setRetryCount((count) => count + 1)}>
            Thử lại
          </button>
        </div>
      )}
      {isLoading && (
        <div className="admin-dashboard-state" role="status" aria-live="polite">
          Đang tải dữ liệu Dashboard...
        </div>
      )}

      {/* 1. Header Row: Title & Action Buttons */}
      <div className="admin-page-header">
        <div className="admin-page-header__left">
          <h1 className="admin-page-header__title">Thống kê hệ thống</h1>
        </div>

        <div className="admin-page-header__actions">
          <button
            type="button"
            className="admin-btn admin-btn-secondary"
            onClick={() => showToast('Đang tạo báo cáo thống kê PDF...')}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
              <polyline points="14 2 14 8 20 8" />
              <line x1="16" y1="13" x2="8" y2="13" />
              <line x1="16" y1="17" x2="8" y2="17" />
              <polyline points="10 9 9 9 8 9" />
            </svg>
            <span>Xuất báo cáo PDF</span>
          </button>

          <button
            type="button"
            className="admin-btn admin-btn-primary"
            onClick={() => navigate('/admin/exams?action=create')}
          >
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tạo bài thi mới</span>
          </button>
        </div>
      </div>

      {/* 2. Top 4 KPI Stat Cards */}
      <div className="admin-kpi-grid">
        {/* Card 1: Tổng số thí sinh */}
        <div className="admin-kpi-card">
          <div className="admin-kpi-card__top">
            <span className="admin-kpi-card__title">Tổng số thí sinh</span>
            <div className="admin-kpi-card__icon-box blue">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="4" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
              </svg>
            </div>
          </div>
          <div className="admin-kpi-card__middle">
            <span className="admin-kpi-card__value">{formatNumber(kpi?.students?.total)}</span>
            <span className="admin-kpi-card__unit">thí sinh</span>
          </div>
          <div className="admin-kpi-card__bottom">
            <span className="admin-kpi-badge positive">{dashboardData ? formatNumber(kpi?.students?.active) : 'Đang tải'}</span>
            <span className="admin-kpi-card__subtext">thí sinh hoạt động</span>
          </div>
          <span className="admin-kpi-card__glow" aria-hidden="true" />
        </div>

        {/* Card 2: Đề thi kích hoạt */}
        <div className="admin-kpi-card">
          <div className="admin-kpi-card__top">
            <span className="admin-kpi-card__title">Đề thi kích hoạt</span>
            <div className="admin-kpi-card__icon-box green">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                <polyline points="14 2 14 8 20 8" />
                <line x1="9" y1="15" x2="15" y2="15" />
              </svg>
            </div>
          </div>
          <div className="admin-kpi-card__middle">
            <span className="admin-kpi-card__value">{formatNumber(kpi?.exams?.active)}</span>
            <span className="admin-kpi-card__unit">đề thi</span>
          </div>
          <div className="admin-kpi-card__bottom">
            <span className="admin-kpi-badge positive">{dashboardData ? formatNumber(kpi?.exams?.total) : 'Đang tải'}</span>
            <span className="admin-kpi-card__subtext">tổng số đề thi</span>
          </div>
          <span className="admin-kpi-card__glow" aria-hidden="true" />
        </div>

        {/* Card 3: Lượt thi hoàn thành */}
        <div className="admin-kpi-card">
          <div className="admin-kpi-card__top">
            <span className="admin-kpi-card__title">Lượt thi ghi nhận</span>
            <div className="admin-kpi-card__icon-box purple">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </div>
          </div>
          <div className="admin-kpi-card__middle">
            <span className="admin-kpi-card__value">{formatNumber(kpi?.exams?.attempts)}</span>
            <span className="admin-kpi-card__unit">lượt thi</span>
          </div>
          <div className="admin-kpi-card__bottom">
            <span className="admin-kpi-badge positive">{dashboardData ? formatNumber(kpi?.exams?.active) : 'Đang tải'}</span>
            <span className="admin-kpi-card__subtext">đề thi đang kích hoạt</span>
          </div>
          <span className="admin-kpi-card__glow" aria-hidden="true" />
        </div>

        {/* Card 4: Tỷ lệ hoàn thành */}
        <div className="admin-kpi-card">
          <div className="admin-kpi-card__top">
            <span className="admin-kpi-card__title">Ngân hàng câu hỏi</span>
            <div className="admin-kpi-card__icon-box amber">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
              </svg>
            </div>
          </div>
          <div className="admin-kpi-card__middle">
            <span className="admin-kpi-card__value">{formatNumber(kpi?.subjects?.total)}</span>
            <span className="admin-kpi-card__unit">môn học</span>
          </div>
          <div className="admin-kpi-card__bottom">
            <span className="admin-kpi-badge positive">{dashboardData ? formatNumber(kpi?.notifications?.unread) : 'Đang tải'}</span>
            <span className="admin-kpi-card__subtext">thông báo chưa đọc</span>
          </div>
          <span className="admin-kpi-card__glow" aria-hidden="true" />
        </div>
      </div>

      {/* 3. Monthly Traffic Statistics Chart Card */}
      <div className="admin-card">
        <div className="admin-card__header">
          <div className="admin-card__title-wrap">
            <h2 className="admin-card__title">Số lượt truy cập hệ thống theo tháng</h2>
          </div>

          <div className="admin-card__controls">
            <svg width="12" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
              <rect x="3" y="5" width="18" height="16" rx="2" />
              <path d="M16 3v4M8 3v4M3 10h18" />
            </svg>
            <select
              className="admin-select"
              value={selectedYear}
              onChange={(e) => setSelectedYear(e.target.value)}
            >
              {availableYears.map((year) => (
                <option key={year} value={year}>Năm {year}</option>
              ))}
            </select>
            <svg width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true">
              <path d="m1 1 4 4 4-4" stroke="currentColor" strokeWidth="1.2" />
            </svg>
          </div>
        </div>

        {/* 3 Summary Mini Sub-Cards */}
        <div className="admin-chart-subcards">
          <div className="admin-chart-subcard">
            <div className="admin-chart-subcard__content">
              <span className="admin-chart-subcard__label">Tổng lượt truy cập</span>
              <div className="admin-chart-subcard__value-row">
                <span className="admin-chart-subcard__value">
                  {dashboardData ? formatNumber(monthlySummary?.total_visits) : '—'}
                </span>
                <span className="admin-chart-subcard__unit">
                  {dashboardData ? 'lượt truy cập' : ''}
                </span>
              </div>
            </div>
            <span className="admin-chart-subcard__icon blue" aria-hidden="true">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M3 3v18h18" />
                <path d="m19 9-5 5-4-4-5 5" />
              </svg>
            </span>
          </div>

          <div className="admin-chart-subcard">
            <div className="admin-chart-subcard__content">
              <span className="admin-chart-subcard__label">Trung bình lượt truy cập mỗi tháng</span>
              <div className="admin-chart-subcard__value-row">
                <span className="admin-chart-subcard__value">{formatAverage(monthlySummary?.average_visits_per_month)}</span>
                <span className="admin-chart-subcard__unit">lượt truy cập</span>
              </div>
            </div>
            <span className="admin-chart-subcard__icon slate" aria-hidden="true">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 2" />
              </svg>
            </span>
          </div>

          <div className="admin-chart-subcard">
            <div className="admin-chart-subcard__content">
              <span className="admin-chart-subcard__label">Tháng truy cập nhiều nhất</span>
              <div className="admin-chart-subcard__value-row">
                <span className="admin-chart-subcard__value blue-text">
                  {monthlySummary?.peak_month ? `Tháng ${monthlySummary.peak_month}` : '—'}
                </span>
                <span className="admin-chart-subcard__unit">
                  {dashboardData ? `${formatNumber(monthlySummary?.peak_visits)} lượt truy cập` : ''}
                </span>
              </div>
            </div>
            <span className="admin-chart-subcard__icon green" aria-hidden="true">
              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M3 17 9 11l4 4 8-8" />
                <path d="M15 7h6v6" />
              </svg>
            </span>
          </div>
        </div>

        {/* Interactive 12-Month SVG Chart */}
        <div className="admin-chart-area">
          {hoveredData && (
            <div className="chart-tooltip-box">
              <span>{hoveredData.label}:</span>
              <strong>{formatNumber(hoveredData.count)} lượt truy cập</strong>
            </div>
          )}
          {!isLoading && !errorMessage && !hasMonthlyActivity && (
            <div className="admin-chart-empty">Chưa có lượt truy cập trong năm {selectedYear}.</div>
          )}

          <svg
            className="admin-chart-svg"
            viewBox={`0 0 ${chartWidth} ${chartHeight + 35}`}
            preserveAspectRatio="none"
          >
            <defs>
              <linearGradient id="blueGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stopColor="#0051D5" stopOpacity="0.8" />
                <stop offset="100%" stopColor="#3B82F6" stopOpacity="0.05" />
              </linearGradient>

              <linearGradient id="barGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stopColor="#0051D5" />
                <stop offset="100%" stopColor="#3B82F6" />
              </linearGradient>

              <linearGradient id="barGradientActive" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" stopColor="#2563EB" />
                <stop offset="100%" stopColor="#7C3AED" />
              </linearGradient>
            </defs>

            {/* Grid Lines & Y-Axis Labels */}
            {gridValues.map(({ value, y }) => {
              return (
                <g key={value}>
                  <line
                    x1="0"
                    y1={y}
                    x2={chartWidth}
                    y2={y}
                    className="chart-grid-line"
                  />
                  <text
                    x="4"
                    y={y - 4}
                    className="chart-axis-label"
                  >
                    {formatNumber(value)}
                  </text>
                </g>
              );
            })}

            {/* Area Fill under the line */}
            <path d={areaPathStr} className="chart-area-fill" />

            {/* Trendline */}
            <polyline points={polylineStr} className="chart-line" />

            {/* Columns (Bars) & X-Axis Month Labels */}
            {points.map((p) => {
              const bHeight = (p.count / chartMaximum) * chartHeight;
              const bY = chartHeight - bHeight;
              const isHovered = hoveredData?.month === p.month;

              return (
                <g
                  key={p.month}
                  onMouseEnter={() => setHoveredData(p)}
                >
                  {/* Bar */}
                  <rect
                    x={p.x - barWidth / 2}
                    y={bY}
                    width={barWidth}
                    height={bHeight}
                    rx="5"
                    fill={isHovered ? 'url(#barGradientActive)' : 'url(#barGradient)'}
                    opacity={isHovered ? 1 : 0.85}
                    className="chart-bar"
                  />

                  {/* Dot on line */}
                  <circle
                    cx={p.x}
                    cy={p.y}
                    r={isHovered ? 6 : 4}
                    className="chart-dot"
                  />

                  {/* Month Label */}
                  <text
                    x={p.x}
                    y={chartHeight + 20}
                    textAnchor="middle"
                    className="chart-axis-label"
                    fontWeight={isHovered ? '700' : '500'}
                    fill={isHovered ? '#0051D5' : '#64748B'}
                  >
                    {p.month_label}
                  </text>
                </g>
              );
            })}
          </svg>
        </div>

        <div className="admin-chart-legend">
          <div className="admin-chart-legend__items">
            <span className="admin-chart-legend__item">
              <span className="admin-chart-legend__bar-swatch" aria-hidden="true" />
              <span>Lượt truy cập theo tháng</span>
            </span>
            <span className="admin-chart-legend__item">
              <span className="admin-chart-legend__line-swatch" aria-hidden="true" />
              <span>Xu hướng tăng trưởng</span>
            </span>
          </div>
          <span className="admin-chart-legend__meta">Dữ liệu năm {selectedYear}</span>
        </div>
      </div>

      {/* 4. Top 10 Ranked Exams Table Card */}
      <div className="admin-card admin-table-card">
        <div className="admin-table-header">
          <div className="admin-table-header__left">
            <h2 className="admin-card__title">Bảng xếp hạng Top 10 đề thi</h2>
            <span className="admin-badge-count">TOP {formatNumber(topExams.length)}</span>
          </div>

          <div className="admin-page-header__actions">
            <button
              type="button"
              className="admin-btn admin-btn-table-secondary"
              onClick={() => showToast('Đang xuất dữ liệu bảng ra file Excel...')}
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
              </svg>
              <span>Xuất dữ liệu</span>
            </button>

            <button
              type="button"
              className="admin-btn admin-btn-table-primary"
              onClick={() => navigate('/admin/exams')}
            >
              <span>Xem tất cả</span>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <polyline points="9 18 15 12 9 6" />
              </svg>
            </button>
          </div>
        </div>

        <div className="admin-table-container">
          <table className="admin-table">
            <thead>
              <tr>
                <th>Tên kỳ thi</th>
                <th>Số câu hỏi</th>
                <th>Thời lượng làm bài</th>
                <th>Lượt thi</th>
                <th>Thời gian thi</th>
                <th className="admin-table__actions-heading">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              {isLoading ? (
                <tr>
                  <td colSpan="6" className="admin-table-state">Đang tải danh sách đề thi...</td>
                </tr>
              ) : topExams.length === 0 ? (
                <tr>
                  <td colSpan="6" className="admin-table-state">
                    {errorMessage ? 'Không thể tải danh sách đề thi.' : 'Chưa có đề thi nào.'}
                  </td>
                </tr>
              ) : topExams.map((exam) => {
                const examTarget = `/admin/exams/${exam.id}`;
                return (
                  <tr
                    key={exam.id}
                    className="admin-table-row--clickable"
                    onClick={() => navigate(examTarget)}
                  >
                    <td>
                      <button
                        type="button"
                        className="exam-name-link exam-name-cell__title"
                        onClick={(e) => {
                          e.stopPropagation();
                          navigate(examTarget);
                        }}
                      >
                        {exam.name}
                      </button>
                    </td>

                    <td>
                      <span className="exam-questions">{formatNumber(exam.question_count)} câu</span>
                    </td>

                    <td>
                      <span className="exam-duration">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                          <circle cx="12" cy="12" r="9" />
                          <path d="M12 7v5l3 2" />
                        </svg>
                        {formatNumber(exam.duration_minutes)} phút
                      </span>
                    </td>

                    <td>
                      <div className="candidate-cell">
                        <strong>{formatNumber(exam.attempts)}</strong>
                        <span>lượt thi</span>
                      </div>
                    </td>

                    <td>
                      <div className="time-cell">
                        <span className="time-cell__start">BĐ: {formatDateTime(exam.starts_at)}</span>
                        <span className="time-cell__end">KT: {formatDateTime(exam.ends_at)}</span>
                      </div>
                    </td>

                    <td className="admin-table__actions-cell">
                      <div className="table-actions">
                        <button
                          type="button"
                          className="table-action-btn"
                          title="Xem chi tiết kỳ thi"
                          onClick={(e) => {
                            e.stopPropagation();
                            navigate(examTarget);
                          }}
                        >
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                            <circle cx="12" cy="12" r="3" />
                          </svg>
                        </button>

                        <button
                          type="button"
                          className="table-action-btn"
                          title="Chỉnh sửa thông số"
                          onClick={(e) => {
                            e.stopPropagation();
                            navigate(`/admin/exams?examId=${exam.id}&action=edit`);
                          }}
                        >
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                          </svg>
                        </button>

                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

