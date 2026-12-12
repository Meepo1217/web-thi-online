import { useEffect, useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { studentResultApi } from '../../services/apiClient';
import { formatDate, formatSpentDuration, mapSubmittedResultToView } from './examViewModel';
import './exam-history.css';

const SUBJECT_COLOR_CYCLE = ['yellow', 'blue', 'purple'];
const MODE_COLOR_MAP = {
  official: 'blue',
  practice: 'green',
  survey: 'purple',
};

function parseFilterDate(rawValue) {
  const trimmed = String(rawValue || '').trim();
  if (trimmed === '') return '';
  if (/^\d{2}\/\d{2}\/\d{4}$/.test(trimmed) || /^\d{4}-\d{2}-\d{2}$/.test(trimmed)) {
    return trimmed;
  }
  return null;
}

function buildPageNumbers(currentPage, lastPage) {
  if (lastPage <= 5) {
    return Array.from({ length: lastPage }, (_, i) => i + 1);
  }
  const start = Math.max(1, Math.min(currentPage - 2, lastPage - 4));
  return Array.from({ length: 5 }, (_, i) => start + i);
}

/**
 * ExamHistoryPage - Màn hình Lịch sử & Kết quả thi của Sinh viên
 */
export default function ExamHistoryPage({ onViewResult }) {
  const { user } = useAuth();

  // Bộ lọc tìm kiếm
  const [searchTerm, setSearchTerm] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [selectedMode, setSelectedMode] = useState('all');
  const [selectedScore, setSelectedScore] = useState('all');
  const [dateFilter, setDateFilter] = useState('');
  const [validDateFilter, setValidDateFilter] = useState('');

  // Dữ liệu & phân trang
  const [results, setResults] = useState([]);
  const [pageSize, setPageSize] = useState(10);
  const [currentPage, setCurrentPage] = useState(1);
  const [jumpPageInput, setJumpPageInput] = useState('1');
  const [pagination, setPagination] = useState({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  });

  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState('');
  const [loadingDetailId, setLoadingDetailId] = useState(null);
  const [refreshTick, setRefreshTick] = useState(0);

  // Debounce từ khóa tìm kiếm 350ms
  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedSearch(searchTerm.trim());
    }, 350);
    return () => window.clearTimeout(timer);
  }, [searchTerm]);

  useEffect(() => {
    let isCancelled = false;

    studentResultApi
      .list({
        search: debouncedSearch,
        mode: selectedMode,
        scoreRange: selectedScore,
        fromDate: validDateFilter,
        page: currentPage,
        perPage: pageSize,
      })
      .then((res) => {
        if (isCancelled) return;
        const items = Array.isArray(res?.data?.results) ? res.data.results : [];
        const pageMeta = res?.data?.pagination || {
          current_page: 1,
          last_page: 1,
          per_page: pageSize,
          total: items.length,
          from: items.length > 0 ? 1 : 0,
          to: items.length,
        };

        setResults(items);
        setPagination(pageMeta);
        setJumpPageInput(String(pageMeta.current_page || 1));
        setErrorMessage('');
      })
      .catch((err) => {
        if (isCancelled) return;
        setErrorMessage(err?.message || 'Không thể tải lịch sử bài thi. Vui lòng thử lại.');
      })
      .finally(() => {
        if (!isCancelled) {
          setIsLoading(false);
        }
      });

    return () => {
      isCancelled = true;
    };
  }, [currentPage, debouncedSearch, pageSize, refreshTick, selectedMode, selectedScore, validDateFilter]);

  const handleRetry = () => {
    setIsLoading(true);
    setErrorMessage('');
    setRefreshTick((t) => t + 1);
  };

  const handleResetFilters = () => {
    setSearchTerm('');
    setDebouncedSearch('');
    setSelectedMode('all');
    setSelectedScore('all');
    setDateFilter('');
    setValidDateFilter('');
    setCurrentPage(1);
    setJumpPageInput('1');
  };

  const handleReviewClick = async (item) => {
    if (!onViewResult || loadingDetailId !== null) {
      return;
    }

    setLoadingDetailId(item.id);
    setErrorMessage('');

    try {
      const res = await studentResultApi.show(item.id);
      if (res?.data?.result) {
        onViewResult(mapSubmittedResultToView(res.data.result, user));
      }
    } catch (err) {
      setErrorMessage(err?.message || 'Không thể tải chi tiết bài thi.');
    } finally {
      setLoadingDetailId(null);
    }
  };

  const lastPage = Math.max(1, Number(pagination.last_page) || 1);
  const pageNumbers = buildPageNumbers(currentPage, lastPage);

  const handleJumpPage = (e) => {
    if (e.key === 'Enter') {
      const pageNum = parseInt(jumpPageInput, 10);
      if (pageNum >= 1 && pageNum <= lastPage) {
        setCurrentPage(pageNum);
      } else {
        setJumpPageInput(String(currentPage));
      }
    }
  };

  const dateHasPartialInput = dateFilter.trim() !== '' && parseFilterDate(dateFilter) === null;

  return (
    <main className="exam-history-main">
      <div className="exam-history-container">
        {/* 1. Tiêu đề trang */}
        <div className="history-header-row">
          <div>
            <h1 className="history-heading-title">Lịch sử thi</h1>
            <p className="history-subtitle-meta">
              Xem lại kết quả, bài làm chi tiết và tiến độ các kỳ thi đã hoàn thành
            </p>
          </div>
        </div>

        {/* 2. Thẻ Bộ lọc tìm kiếm */}
        <div className="history-filter-card">
          <div className="filter-card-header">
            <div className="filter-header-left">
              <span className="filter-icon-blue">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                  <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
              </span>
              <span className="filter-header-title">Bộ lọc tìm kiếm</span>
              <span className="filter-header-desc">• Tra cứu kết quả các kỳ thi đã tham gia</span>
            </div>
            <button type="button" onClick={handleResetFilters} className="btn-filter-reset">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"></path>
                <path d="M21 3v5h-5"></path>
                <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"></path>
                <path d="M8 16H3v5"></path>
              </svg>
              <span>Đặt lại</span>
            </button>
          </div>

          <div className="filter-controls-row">
            {/* Control 1: Tìm kiếm */}
            <div className="filter-control-item">
              <label className="filter-control-label">Tìm kiếm đề thi</label>
              <div className="filter-input-wrap">
                <span className="filter-input-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                </span>
                <input
                  type="text"
                  className="filter-input-field"
                  placeholder="Tìm theo tên môn, mã phòng, mã đề..."
                  value={searchTerm}
                  onChange={(e) => {
                    setSearchTerm(e.target.value);
                    setCurrentPage(1);
                  }}
                />
              </div>
            </div>

            {/* Control 2: Chế độ thi */}
            <div className="filter-control-item">
              <label className="filter-control-label">Chế độ thi</label>
              <div className="filter-input-wrap">
                <select
                  className="filter-select-field"
                  value={selectedMode}
                  onChange={(e) => {
                    setSelectedMode(e.target.value);
                    setCurrentPage(1);
                  }}
                >
                  <option value="all">Tất cả chế độ</option>
                  <option value="official">Thi chính thức</option>
                  <option value="practice">Thi thử</option>
                  <option value="survey">Khảo sát</option>
                </select>
                <span className="filter-select-chevron">
                  <svg width="10" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" strokeWidth="1.8">
                    <path d="M1 1l4 4 4-4" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </div>
            </div>

            {/* Control 3: Mức điểm đạt được */}
            <div className="filter-control-item">
              <label className="filter-control-label">Mức điểm đạt được</label>
              <div className="filter-input-wrap">
                <select
                  className="filter-select-field"
                  value={selectedScore}
                  onChange={(e) => {
                    setSelectedScore(e.target.value);
                    setCurrentPage(1);
                  }}
                >
                  <option value="all">Tất cả mức điểm</option>
                  <option value="high">Xuất sắc (≥ 9.0)</option>
                  <option value="good">Giỏi (8.0 - 8.9)</option>
                  <option value="medium">Đạt (5.0 - 7.9)</option>
                  <option value="fail">Chưa đạt (&lt; 5.0)</option>
                </select>
                <span className="filter-select-chevron">
                  <svg width="10" height="6" viewBox="0 0 10 6" fill="none" stroke="currentColor" strokeWidth="1.8">
                    <path d="M1 1l4 4 4-4" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </span>
              </div>
            </div>

            {/* Control 4: Từ ngày */}
            <div className="filter-control-item">
              <label className="filter-control-label">Từ ngày</label>
              <div className="filter-input-wrap">
                <span className="filter-input-icon">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                  </svg>
                </span>
                <input
                  type="text"
                  className="filter-input-field"
                  placeholder="dd/mm/yyyy"
                  value={dateFilter}
                  onChange={(e) => {
                    const nextValue = e.target.value;
                    setDateFilter(nextValue);
                    const parsed = parseFilterDate(nextValue);
                    if (parsed !== null) {
                      setValidDateFilter(parsed);
                      setCurrentPage(1);
                    }
                  }}
                  title={dateHasPartialInput ? 'Nhập đủ định dạng dd/mm/yyyy (vd: 08/12/2026)' : ''}
                />
              </div>
            </div>
          </div>
        </div>

        {errorMessage && (
          <div
            style={{
              width: '100%',
              padding: '12px 16px',
              background: '#FEF2F2',
              border: '1px solid #FECACA',
              borderRadius: '8px',
              color: '#991B1B',
              fontSize: '13px',
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              boxSizing: 'border-box',
            }}
          >
            <span>{errorMessage}</span>
            <button type="button" className="btn-view-result" onClick={handleRetry}>
              Thử lại
            </button>
          </div>
        )}

        {/* 3. Bảng Dữ liệu Kết quả thi */}
        <div className="history-table-card">
          <div className="history-table-scroll">
            <table className="history-data-table">
              <thead>
                <tr>
                  <th>ĐỀ THI & HỌC PHẦN</th>
                  <th>CHẾ ĐỘ</th>
                  <th>ĐIỂM SỐ</th>
                  <th>SỐ CÂU ĐÚNG</th>
                  <th>THỜI GIAN</th>
                  <th>TRẠNG THÁI</th>
                  <th className="text-right">THAO TÁC</th>
                </tr>
              </thead>
              <tbody>
                {isLoading ? (
                  <tr>
                    <td colSpan="7" style={{ textAlign: 'center', padding: '40px', color: '#64748B' }}>
                      Đang tải lịch sử bài thi...
                    </td>
                  </tr>
                ) : results.length > 0 ? (
                  results.map((item, idx) => {
                    const subjectColor = SUBJECT_COLOR_CYCLE[(item.subject?.id || idx) % SUBJECT_COLOR_CYCLE.length];
                    const modeColor = MODE_COLOR_MAP[item.mode] || 'blue';
                    const scoreNum = Number(item.score ?? 0);
                    const scoreClass = scoreNum >= 8.5 ? 'high' : scoreNum >= 5.0 ? 'pass' : 'fail';
                    const isFailStatus = item.is_passed === false || item.status === 'auto_submitted';
                    const isReviewLoading = loadingDetailId === item.id;

                    return (
                      <tr key={item.id}>
                        {/* Đề thi & Học phần */}
                        <td>
                          <div className="exam-item-info-cell">
                            <div className={`subject-icon-box ${subjectColor}`}>
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                              </svg>
                            </div>
                            <div className="exam-meta-text-col">
                              <span className="exam-item-title">{item.title}</span>
                              <span className="exam-item-submeta">
                                Mã phòng: {item.room_code}
                                {item.exam_code ? ` • Mã đề: ${item.exam_code}` : ''}
                                {item.submitted_at ? ` • ${formatDate(item.submitted_at)}` : ''}
                              </span>
                            </div>
                          </div>
                        </td>

                        {/* Chế độ thi */}
                        <td>
                          <span className={`mode-badge ${modeColor}`}>{item.mode_label}</span>
                        </td>

                        {/* Điểm số */}
                        <td>
                          <span className={`exam-score-text ${scoreClass}`}>
                            {scoreNum.toFixed(1)}
                          </span>
                        </td>

                        {/* Số câu đúng */}
                        <td>
                          <span className="exam-correct-text">
                            {item.correct_count}/{item.total_questions}
                          </span>
                        </td>

                        {/* Thời gian */}
                        <td>
                          <span className="exam-time-text">
                            {formatSpentDuration(item.duration_seconds)}
                          </span>
                        </td>

                        {/* Trạng thái */}
                        <td>
                          <span
                            className="status-pill"
                            style={
                              isFailStatus && item.is_passed === false
                                ? {
                                    background: '#FEF2F2',
                                    borderColor: '#FECACA',
                                    color: '#B91C1C',
                                  }
                                : undefined
                            }
                          >
                            <span
                              className="status-pill-dot"
                              style={
                                isFailStatus && item.is_passed === false
                                  ? { background: '#DC2626' }
                                  : undefined
                              }
                            ></span>
                            <span>{item.status_label}</span>
                          </span>
                        </td>

                        {/* Nút Thao tác */}
                        <td style={{ textAlign: 'right' }}>
                          <button
                            type="button"
                            className="btn-view-result"
                            disabled={loadingDetailId !== null}
                            onClick={() => handleReviewClick(item)}
                            title="Xem lại bài thi & đáp án chi tiết"
                          >
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                              <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <span>{isReviewLoading ? 'Đang tải...' : 'Xem lại'}</span>
                          </button>
                        </td>
                      </tr>
                    );
                  })
                ) : (
                  <tr>
                    <td colSpan="7" style={{ textAlign: 'center', padding: '40px', color: '#64748B' }}>
                      {debouncedSearch || selectedMode !== 'all' || selectedScore !== 'all' || validDateFilter
                        ? 'Không tìm thấy bài thi nào phù hợp với bộ lọc.'
                        : 'Bạn chưa hoàn thành bài thi nào.'}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {/* 4. Thanh phân trang */}
          <div className="history-pagination-row">
            <div className="pagination-left-info">
              <span>Hiển thị</span>
              <select
                className="pagination-select-limit"
                value={pageSize}
                onChange={(e) => {
                  setPageSize(Number(e.target.value));
                  setCurrentPage(1);
                }}
              >
                <option value={10}>10</option>
                <option value={20}>20</option>
                <option value={50}>50</option>
              </select>
              <span>
                trong <strong>{pagination.total}</strong> bài thi
              </span>
            </div>

            <div className="pagination-controls-center">
              <button
                type="button"
                className="btn-page-nav"
                onClick={() => setCurrentPage(1)}
                disabled={currentPage <= 1 || isLoading}
                title="Trang đầu"
              >
                &laquo;
              </button>
              <button
                type="button"
                className="btn-page-nav"
                onClick={() => setCurrentPage((p) => Math.max(1, p - 1))}
                disabled={currentPage <= 1 || isLoading}
                title="Trang trước"
              >
                &lsaquo;
              </button>
              {pageNumbers.map((pageNum) => (
                <button
                  key={pageNum}
                  type="button"
                  className={`btn-page-nav ${currentPage === pageNum ? 'active' : ''}`}
                  disabled={isLoading}
                  onClick={() => setCurrentPage(pageNum)}
                >
                  {pageNum}
                </button>
              ))}
              <button
                type="button"
                className="btn-page-nav"
                onClick={() => setCurrentPage((p) => Math.min(lastPage, p + 1))}
                disabled={currentPage >= lastPage || isLoading}
                title="Trang sau"
              >
                &rsaquo;
              </button>
              <button
                type="button"
                className="btn-page-nav"
                onClick={() => setCurrentPage(lastPage)}
                disabled={currentPage >= lastPage || isLoading}
                title="Trang cuối"
              >
                &raquo;
              </button>
            </div>

            <div className="pagination-jump-right">
              <span>Đến trang</span>
              <input
                type="text"
                className="pagination-jump-input"
                value={jumpPageInput}
                onChange={(e) => setJumpPageInput(e.target.value)}
                onKeyDown={handleJumpPage}
              />
            </div>
          </div>
        </div>
      </div>
    </main>
  );
}
