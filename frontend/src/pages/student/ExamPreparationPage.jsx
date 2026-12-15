import { useEffect, useState } from 'react'
import { studentExamApi } from '../../services/apiClient'
import { buildExamViewModel, formatDurationSeconds, resolveExamActionLabel } from './examViewModel'
import './pages.css'

export default function ExamPreparationPage({ exam, onBack, onStartExam }) {
  const [detail, setDetail] = useState(() => (exam ? buildExamViewModel(exam) : null))
  const [isLoading, setIsLoading] = useState(Boolean(exam?.id))
  const [isStarting, setIsStarting] = useState(false)
  const [errorMessage, setErrorMessage] = useState('')

  const examId = exam?.id

  useEffect(() => {
    if (!examId) {
      return undefined
    }

    let isCancelled = false

    studentExamApi
      .show(examId)
      .then((res) => {
        if (isCancelled || !res?.data?.exam) return
        setDetail(buildExamViewModel(res.data.exam))
        setErrorMessage('')
      })
      .catch((err) => {
        if (isCancelled) return
        setErrorMessage(err?.message || 'Không thể tải thông tin phòng thi.')
      })
      .finally(() => {
        if (!isCancelled) setIsLoading(false)
      })

    return () => {
      isCancelled = true
    }
  }, [examId])

  if (!detail) {
    return (
      <main className="prep-main-canvas">
        <div className="prep-main-container">
          <div className="exams-state-box error" style={{ width: '1152px' }}>
            <span>{errorMessage || 'Chưa chọn bài thi. Vui lòng quay lại danh sách bài thi.'}</span>
            {onBack && (
              <button type="button" className="btn-refresh-sm" onClick={onBack}>
                Về trang chủ
              </button>
            )}
          </div>
        </div>
      </main>
    )
  }

  const latestAttempt = detail.latest_attempt || null
  const attemptsUsed = detail.attempts_used ?? 0
  const attemptsLimitLabel =
    detail.max_attempts === null || detail.max_attempts === undefined ? '∞' : detail.max_attempts
  const canStart = Boolean(detail.can_start) && !isLoading && !isStarting
  const startLabel = resolveExamActionLabel(detail, { forPrep: true })

  const handleStart = async () => {
    if (!canStart || !onStartExam) {
      return
    }

    setIsStarting(true)
    setErrorMessage('')

    try {
      const res = await studentExamApi.start(detail.id)
      const attempt = res?.data?.attempt || null
      onStartExam(detail, attempt)
    } catch (err) {
      setErrorMessage(err?.message || 'Không thể bắt đầu bài thi. Vui lòng thử lại.')
    } finally {
      setIsStarting(false)
    }
  }

  const attemptStatusLabel = latestAttempt
    ? latestAttempt.status === 'auto_submitted' || latestAttempt.status === 'expired'
      ? 'Hết giờ (Tự nộp)'
      : 'Đã nộp bài'
    : detail.has_in_progress_attempt
      ? 'Đang làm dở'
      : 'Chưa hoàn thành'

  return (
    <main className="prep-main-canvas">
      <div className="prep-main-container">

        {/* Breadcrumb / Tiêu đề mục */}
        <div className="prep-breadcrumb-title">
          {onBack && (
            <button type="button" className="btn-back-link" onClick={onBack}>
              <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" />
              </svg>
              Trang chủ
            </button>
          )}
          {onBack && <span>/</span>}
          <span>Thông tin đề thi</span>
        </div>

        {errorMessage && (
          <div className="exams-state-box error" style={{ width: '1152px' }}>
            <span>{errorMessage}</span>
          </div>
        )}

        {/* KHỐI 1: THÔNG TIN ĐỀ THI */}
        <section className="prep-exam-info-card">

          {/* Cột trái: Thẻ phòng thi Gradient xanh */}
          <div className="prep-room-card-left">
            <div className="prep-room-tag-top">
              <span className="prep-room-tag-text">MÃ PHÒNG THI / HỌC PHẦN</span>
              <div className="prep-room-tag-icon">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
              </div>
            </div>

            <div className="prep-room-center-box">
              <h3 className="prep-room-center-heading">{detail.room}</h3>
              {detail.shift && <div className="prep-shift-badge-red">{detail.shift}</div>}
            </div>

            <div className="prep-room-footer-row">
              <span className="prep-room-code-text">{detail.roomCode}</span>
              <div className="prep-room-footer-icon">
                <svg width="15" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
              </div>
            </div>
          </div>

          {/* Cột phải: Chi tiết đề thi & Các nút hành động */}
          <div className="prep-exam-details-right">
            <div className="prep-exam-details-content">
              <h1 className="prep-exam-h1-title">{detail.title}</h1>

              <div className="prep-status-row">
                <div className="prep-status-icon-circle">✓</div>
                <span className="prep-status-label">
                  {detail.status}
                  {detail.subject?.name ? ` • ${detail.subject.name}` : ''}
                </span>
              </div>

              <div className="prep-meta-tags-row">
                <div className="prep-meta-item">
                  <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                  <span>{detail.date}</span>
                </div>

                <span className="prep-meta-separator">|</span>

                <div className="prep-meta-item">
                  <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#0051D5">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <span>{detail.duration}</span>
                </div>

                <span className="prep-meta-separator">|</span>

                <div className="prep-meta-item">
                  <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="#D97706">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                  </svg>
                  <span>{detail.questions}</span>
                </div>
              </div>

              {detail.description && (
                <div className="prep-time-window-label" style={{ maxWidth: '700px' }}>
                  {detail.description}
                </div>
              )}

              <div className="prep-time-window-section">
                <span className="prep-time-window-label">Thời gian làm bài</span>
                <div className="prep-time-window-val">
                  <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <span>{detail.timeWindow}</span>
                </div>
              </div>
            </div>

            <div className="prep-action-area">
              {!detail.can_start && detail.start_block_reason && (
                <div className="prep-block-reason">{detail.start_block_reason}</div>
              )}

              <div className="prep-action-buttons-row">
                <button
                  type="button"
                  className="btn-start-exam-blue"
                  onClick={handleStart}
                  disabled={!canStart}
                  title={!detail.can_start ? detail.start_block_reason || '' : ''}
                >
                  <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                  </svg>
                  <span>{isLoading ? 'Đang tải...' : isStarting ? 'Đang mở đề...' : startLabel}</span>
                </button>

                <button type="button" className="btn-back-exam-outline" onClick={onBack}>
                  <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="#059669">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                  </svg>
                  <span>Quay lại</span>
                </button>
              </div>
            </div>
          </div>

        </section>

        {/* KHỐI 2: KẾT QUẢ LẦN THI GẦN NHẤT */}
        <section className="prep-results-card">
          <div className="prep-tab-header-strip">
            <button type="button" className="prep-active-tab-btn">
              {detail.mode === 'Thi thử' ? 'Kết quả ôn tập' : 'Kết quả gần nhất'}
            </button>
          </div>

          <div className="prep-results-body">
            <span className="prep-mode-text">Chế độ: {detail.mode}</span>
            <span className="prep-score-subtext">
              {latestAttempt ? `Lần thi thứ ${latestAttempt.attempt_number}` : 'Chưa có kết quả lần thi nào'}
            </span>

            <div className="prep-metrics-row">
              <div className="prep-metric-box">
                <div className="prep-score-square-badge">
                  {latestAttempt ? Number(latestAttempt.score).toFixed(1) : '0'}
                </div>
                <div className="prep-metric-texts">
                  <span className="prep-metric-title">Điểm số đạt được</span>
                  <span className="prep-metric-num">
                    {latestAttempt ? Number(latestAttempt.score).toFixed(1) : '0.0'} / 10
                  </span>
                </div>
              </div>

              <div className="prep-metric-box">
                <div className="prep-metric-texts">
                  <span className="prep-metric-title">Số câu đúng</span>
                  <span className="prep-metric-num">{latestAttempt ? latestAttempt.correct_count : 0}</span>
                </div>
              </div>

              <div className="prep-metric-box">
                <div className="prep-metric-texts">
                  <span className="prep-metric-title">Số câu sai</span>
                  <span className="prep-metric-num">{latestAttempt ? latestAttempt.wrong_count : 0}</span>
                </div>
              </div>

              <div className="prep-metric-box">
                <div className="prep-metric-texts">
                  <span className="prep-metric-title">Bỏ trống</span>
                  <span className="prep-metric-num">
                    {latestAttempt ? latestAttempt.skip_count : parseInt(detail.questions, 10) || 0}
                  </span>
                </div>
              </div>
            </div>

            <div className="prep-results-footer-strip">
              <div className="prep-results-meta-list">
                <span>
                  Thời gian làm bài:{' '}
                  <strong>{formatDurationSeconds(latestAttempt ? latestAttempt.duration_seconds : 0)}</strong>
                </span>
                <span>
                  Lượt thi: <strong>{attemptsUsed}/{attemptsLimitLabel}</strong>
                </span>
                <span>
                  Trạng thái: <strong>{attemptStatusLabel}</strong>
                </span>
              </div>
            </div>
          </div>
        </section>

      </div>
    </main>
  )
}
