import { useCallback, useEffect, useRef, useState } from 'react'
import { studentExamApi } from '../../services/apiClient'
import { buildExamViewModel, resolveExamActionLabel } from './examViewModel'
import './pages.css'

const PAGE_SIZE = 6

const MAIN_FILTERS = [
  { key: 'all', label: 'Tất cả' },
  { key: 'ongoing', label: 'Kỳ thi đang diễn ra' },
  { key: 'upcoming', label: 'Kỳ thi sắp tới' },
  { key: 'trial', label: 'Bài thi thử' },
  { key: 'completed', label: 'Đã hoàn thành' },
]

const SUB_FILTERS = [
  { key: 'all', label: 'Tất cả' },
  { key: 'open', label: 'Đang mở' },
  { key: 'upcoming', label: 'Sắp tới' },
]

function buildPageNumbers(currentPage, lastPage) {
  if (lastPage <= 5) {
    return Array.from({ length: lastPage }, (_, index) => index + 1)
  }

  const pages = new Set([1, lastPage, currentPage - 1, currentPage, currentPage + 1])
  const sorted = [...pages].filter((page) => page >= 1 && page <= lastPage).sort((a, b) => a - b)
  const result = []

  sorted.forEach((page, index) => {
    if (index > 0 && page - sorted[index - 1] > 1) {
      result.push('ellipsis-' + page)
    }
    result.push(page)
  })

  return result
}

export default function StudentDashboardPage({ onSelectExam }) {
  const [searchInput, setSearchInput] = useState('')
  const [appliedSearch, setAppliedSearch] = useState('')
  const [activeFilterTag, setActiveFilterTag] = useState('all')
  const [activeSubFilter, setActiveSubFilter] = useState('all')
  const [currentPage, setCurrentPage] = useState(1)

  const [exams, setExams] = useState([])
  const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0, from: 0, to: 0 })
  const [isLoading, setIsLoading] = useState(true)
  const [errorMessage, setErrorMessage] = useState('')
  const [reloadToken, setReloadToken] = useState(0)

  const searchInputRef = useRef(null)

  useEffect(() => {
    let isCancelled = false

    studentExamApi
      .list({
        search: appliedSearch,
        filter: activeFilterTag,
        availability: activeSubFilter,
        page: currentPage,
        perPage: PAGE_SIZE,
      })
      .then((res) => {
        if (isCancelled) return
        setExams((res?.data?.exams || []).map(buildExamViewModel))
        setPagination(res?.data?.pagination || { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 })
        setErrorMessage('')
      })
      .catch((err) => {
        if (isCancelled) return
        setExams([])
        setErrorMessage(err?.message || 'Không thể tải danh sách bài thi.')
      })
      .finally(() => {
        if (!isCancelled) setIsLoading(false)
      })

    return () => {
      isCancelled = true
    }
  }, [appliedSearch, activeFilterTag, activeSubFilter, currentPage, reloadToken])

  useEffect(() => {
    const handleShortcut = (event) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        searchInputRef.current?.focus()
      }
    }

    window.addEventListener('keydown', handleShortcut)
    return () => window.removeEventListener('keydown', handleShortcut)
  }, [])

  const beginLoading = useCallback(() => {
    setIsLoading(true)
    setErrorMessage('')
  }, [])

  const handleSearchSubmit = (event) => {
    event?.preventDefault()
    beginLoading()
    setAppliedSearch(searchInput.trim())
    setCurrentPage(1)
    setReloadToken((value) => value + 1)
  }

  const handleChangeMainFilter = (key) => {
    if (key === activeFilterTag) return
    beginLoading()
    setActiveFilterTag(key)
    setCurrentPage(1)
  }

  const handleChangeSubFilter = (key) => {
    if (key === activeSubFilter) return
    beginLoading()
    setActiveSubFilter(key)
    setCurrentPage(1)
  }

  const handleChangePage = (page) => {
    const target = Math.min(Math.max(1, page), pagination.last_page || 1)
    if (target === currentPage) return
    beginLoading()
    setCurrentPage(target)
  }

  const handleRefresh = () => {
    beginLoading()
    setSearchInput('')
    setAppliedSearch('')
    setActiveFilterTag('all')
    setActiveSubFilter('all')
    setCurrentPage(1)
    setReloadToken((value) => value + 1)
  }

  const pageNumbers = buildPageNumbers(pagination.current_page || 1, pagination.last_page || 1)

  return (
    <main className="dashboard-content-canvas">
      <div className="dashboard-container-960">

        {/* Khối Tìm Kiếm & Bộ Lọc Nhanh */}
        <section className="exam-search-box-card">
          <div className="exam-search-heading-block">
            <h1 className="exam-main-title">DANH SÁCH BÀI THI</h1>
            <p className="exam-main-desc">
              Tìm kiếm và tham gia các kỳ thi trực tuyến của trường Đại học Kinh doanh và Công nghệ Hà Nội
            </p>
          </div>

          <form className="search-controls-row" onSubmit={handleSearchSubmit}>
            <div className="search-input-wrapper">
              <svg className="search-leading-icon" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <input
                ref={searchInputRef}
                type="text"
                className="search-input-field"
                placeholder="Nhập mã phòng thi chính thức hoặc tìm bài thi công khai..."
                value={searchInput}
                onChange={(e) => setSearchInput(e.target.value)}
              />
              <div className="search-kbd-badge">
                <span>Ctrl</span>
                <span>+</span>
                <span>K</span>
              </div>
            </div>

            <button type="submit" className="btn-search-primary">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
              <span>Tìm kiếm</span>
            </button>
          </form>

          <div className="filter-tags-row">
            <div className="filter-tags-label">
              <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
              </svg>
              <span>Bộ lọc:</span>
            </div>

            {MAIN_FILTERS.map((filter) => (
              <button
                key={filter.key}
                type="button"
                className={`filter-tag-pill ${activeFilterTag === filter.key ? 'active' : ''}`}
                onClick={() => handleChangeMainFilter(filter.key)}
              >
                {filter.label}
              </button>
            ))}
          </div>
        </section>

        {/* Khối Danh Sách & Điều Khiển Bài Thi */}
        <div className="exams-section-wrapper">
          <div className="section-controls-bar">
            <div className="section-controls-top-row">
              <div className="section-heading-with-icon">
                <svg width="20" height="17" viewBox="0 0 24 24" fill="#0051D5">
                  <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z" />
                </svg>
                <h2 className="section-h2-title">Bài thi khả dụng</h2>
              </div>

              <button type="button" className="btn-refresh-sm" onClick={handleRefresh}>
                Làm mới
              </button>
            </div>

            <div className="section-filter-btns-row">
              {SUB_FILTERS.map((filter) => (
                <button
                  key={filter.key}
                  type="button"
                  className={`filter-btn-pill-sm ${activeSubFilter === filter.key ? 'active' : ''}`}
                  onClick={() => handleChangeSubFilter(filter.key)}
                >
                  {filter.label}
                </button>
              ))}
            </div>
          </div>

          {errorMessage && (
            <div className="exams-state-box error">
              <span>{errorMessage}</span>
              <button type="button" className="btn-refresh-sm" onClick={handleRefresh}>
                Thử lại
              </button>
            </div>
          )}

          {!errorMessage && isLoading && exams.length === 0 && (
            <div className="exams-state-box">Đang tải danh sách bài thi...</div>
          )}

          {!errorMessage && !isLoading && exams.length === 0 && (
            <div className="exams-state-box">Không tìm thấy bài thi nào phù hợp với bộ lọc hiện tại.</div>
          )}

          {/* Lưới Thẻ Bài Thi */}
          {exams.length > 0 && (
            <div className="exams-cards-grid" style={{ opacity: isLoading ? 0.6 : 1 }}>
              {exams.map((card) => (
                <article key={card.id} className="exam-figma-card">
                  <div className="card-header-top">
                    <div className="card-department-title">{card.department}</div>
                    <div className={`card-room-badge ${card.roomClass}`}>{card.room}</div>
                    <div className="card-status-time">{card.statusTime}</div>
                    <div className="card-shift-text">{card.shift}</div>
                  </div>

                  <div className="card-body-content">
                    <h3 className="card-exam-name">{card.title}</h3>

                    <div className="card-meta-line">
                      <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                      </svg>
                      <span>{card.date}</span>
                    </div>

                    <div className="card-meta-dual-row">
                      <div className="card-meta-subitem">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#D97706">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{card.duration}</span>
                      </div>

                      <div className="card-meta-subitem">
                        <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="#0051D5">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span>{card.questions}</span>
                      </div>
                    </div>

                    <div className="card-divider-school">
                      <div className="school-tag-row">
                        <div className="school-check-badge">✓</div>
                        <span className="school-status-text">{card.mode} • {card.status}</span>
                      </div>
                      <span className="school-name-text">{card.school}</span>
                    </div>

                    <div className="card-action-btn-wrap">
                      <button
                        type="button"
                        className="btn-card-action"
                        onClick={() => onSelectExam && onSelectExam(card)}
                      >
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>{resolveExamActionLabel(card)}</span>
                      </button>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          )}

          {/* Thanh Phân Trang */}
          {pagination.total > 0 && (
            <div className="bottom-pagination-row">
              <div className="pagination-info-text">
                Hiển thị <strong>{pagination.from} - {pagination.to}</strong> trong tổng số <strong>{pagination.total}</strong> bài thi
              </div>

              <div className="pagination-buttons-group">
                <button
                  type="button"
                  className="btn-page-nav"
                  disabled={pagination.current_page <= 1}
                  onClick={() => handleChangePage(pagination.current_page - 1)}
                >
                  <svg width="5" height="8" viewBox="0 0 5 8" fill="none" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M4 1L1 4l3 3" />
                  </svg>
                  <span>Trước</span>
                </button>

                {pageNumbers.map((page) =>
                  typeof page === 'number' ? (
                    <button
                      key={page}
                      type="button"
                      className={`btn-page-number ${pagination.current_page === page ? 'active' : ''}`}
                      onClick={() => handleChangePage(page)}
                    >
                      {page}
                    </button>
                  ) : (
                    <span key={page} className="pagination-ellipsis">...</span>
                  )
                )}

                <button
                  type="button"
                  className="btn-page-nav"
                  disabled={pagination.current_page >= pagination.last_page}
                  onClick={() => handleChangePage(pagination.current_page + 1)}
                >
                  <span>Sau</span>
                  <svg width="5" height="8" viewBox="0 0 5 8" fill="none" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M1 1l3 3-3 3" />
                  </svg>
                </button>
              </div>
            </div>
          )}

        </div>

      </div>
    </main>
  )
}
