import { useCallback, useEffect, useRef, useState } from 'react'
import AntiCheatShield from '../../components/exam/AntiCheatShield'
import { useAuth } from '../../context/AuthContext'
import { studentExamApi } from '../../services/apiClient'
import { mapSubmittedResultToView } from './examViewModel'
import './take-exam.css'

function computeDeadlineTimestamp(remainingSeconds) {
  return Date.now() + Math.max(0, Number(remainingSeconds)) * 1000
}

function formatCountdown(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const hours = Math.floor(safe / 3600)
  const minutes = Math.floor((safe % 3600) / 60)
  const seconds = safe % 60

  if (hours > 0) {
    return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
  }

  return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
}

function hydrateStateFromAttempt(attemptData) {
  const list = Array.isArray(attemptData?.questions) ? attemptData.questions : []
  const answersMap = {}
  const flagsMap = {}

  list.forEach((item) => {
    if (item.selected_option_id !== null && item.selected_option_id !== undefined) {
      answersMap[item.question_id] = Number(item.selected_option_id)
    }
    if (item.is_flagged) {
      flagsMap[item.question_id] = true
    }
  })

  return {
    questions: list,
    answersMap,
    flagsMap,
    firstOrder: list[0]?.order || 1,
  }
}

export default function TakeExamPage({
  exam,
  initialAttempt = null,
  attemptId: propAttemptId = null,
  onBack,
  onComplete,
}) {
  const { user } = useAuth()

  const [attempt, setAttempt] = useState(initialAttempt)
  const [questions, setQuestions] = useState(() =>
    initialAttempt ? hydrateStateFromAttempt(initialAttempt).questions : []
  )
  const [selectedAnswers, setSelectedAnswers] = useState(() =>
    initialAttempt ? hydrateStateFromAttempt(initialAttempt).answersMap : {}
  )
  const [flaggedQuestions, setFlaggedQuestions] = useState(() =>
    initialAttempt ? hydrateStateFromAttempt(initialAttempt).flagsMap : {}
  )
  const [activeOrder, setActiveOrder] = useState(() =>
    initialAttempt ? hydrateStateFromAttempt(initialAttempt).firstOrder : 1
  )

  const targetAttemptId = propAttemptId || exam?.in_progress_attempt_id || null
  const targetExamId = exam?.id || null
  const hasAttemptSource = Boolean(initialAttempt || targetAttemptId || targetExamId)

  const [isLoading, setIsLoading] = useState(() => !initialAttempt && hasAttemptSource)
  const [loadError, setLoadError] = useState(() =>
    !hasAttemptSource ? 'Không tìm thấy phiên làm bài thi. Vui lòng quay lại chọn bài thi.' : ''
  )
  const [actionBanner, setActionBanner] = useState('')
  const [syncStatus, setSyncStatus] = useState('saved') // 'saved' | 'saving' | 'error'
  const [isInteractionLocked, setIsInteractionLocked] = useState(false)
  const [isSubmitting, setIsSubmitting] = useState(false)
  const [antiCheatState, setAntiCheatState] = useState({
    count: initialAttempt?.violation_count ?? 0,
    penaltyPercent: 0,
  })

  const [showConfirmModal, setShowConfirmModal] = useState(false)
  const [confirmPromptText, setConfirmPromptText] = useState('')
  const [confirmRequiresForce, setConfirmRequiresForce] = useState(false)

  const [timeLeft, setTimeLeft] = useState(() =>
    initialAttempt?.remaining_seconds !== null && initialAttempt?.remaining_seconds !== undefined
      ? Number(initialAttempt.remaining_seconds)
      : null
  )

  const deadlineTimestampRef = useRef(null)
  const autoSubmitTriggeredRef = useRef(false)
  const unsyncedAnswersRef = useRef({})
  const syncTimerRef = useRef(null)
  const isSyncingAnswerRef = useRef(false)
  const isSubmittingRef = useRef(false)

  const applyAttemptPayload = useCallback((attemptPayload) => {
    const hydrated = hydrateStateFromAttempt(attemptPayload)
    setAttempt(attemptPayload)
    setQuestions(hydrated.questions)
    setSelectedAnswers(hydrated.answersMap)
    setFlaggedQuestions(hydrated.flagsMap)
    setActiveOrder(hydrated.firstOrder)
    setAntiCheatState((prev) => ({
      ...prev,
      count: attemptPayload?.violation_count ?? prev.count ?? 0,
    }))

    if (
      attemptPayload?.remaining_seconds !== null &&
      attemptPayload?.remaining_seconds !== undefined
    ) {
      const secs = Math.max(0, Number(attemptPayload.remaining_seconds))
      setTimeLeft(secs)
      deadlineTimestampRef.current = computeDeadlineTimestamp(secs)
    } else {
      setTimeLeft(null)
      deadlineTimestampRef.current = null
    }
  }, [])

  const submitToServer = useCallback(
    async ({ forceSubmit = false } = {}) => {
      const currentAttemptId = attempt?.attempt_id || attempt?.id || propAttemptId
      if (!currentAttemptId) {
        return
      }

      if (syncTimerRef.current !== null) {
        window.clearTimeout(syncTimerRef.current)
        syncTimerRef.current = null
      }

      isSubmittingRef.current = true
      setIsSubmitting(true)
      setActionBanner('')

      const pendingAnswers = Object.entries(unsyncedAnswersRef.current).map(
        ([questionId, optionId]) => ({
          question_id: Number(questionId),
          option_id: optionId,
        })
      )

      try {
        const res = await studentExamApi.submitAttempt(currentAttemptId, {
          forceSubmit,
          answers: pendingAnswers,
        })
        unsyncedAnswersRef.current = {}
        setShowConfirmModal(false)

        if (res?.data?.result && onComplete) {
          onComplete(mapSubmittedResultToView(res.data.result, user))
        }
      } catch (err) {
        const errorCode = err?.data?.error_code
        if (errorCode === 'UnansweredQuestions' && !forceSubmit) {
          setConfirmPromptText(
            err?.message || 'Thông báo: còn câu hỏi chưa làm, bạn có muốn nộp bài không ?'
          )
          setConfirmRequiresForce(true)
          setShowConfirmModal(true)
        } else {
          setShowConfirmModal(false)
          setActionBanner(err?.message || 'Không thể nộp bài thi. Vui lòng thử lại.')
        }
      } finally {
        isSubmittingRef.current = false
        setIsSubmitting(false)
      }
    },
    [attempt, onComplete, propAttemptId, user]
  )

  // Khởi tạo mốc deadline khi có sẵn initialAttempt từ trang chuẩn bị thi
  useEffect(() => {
    if (
      initialAttempt &&
      deadlineTimestampRef.current === null &&
      initialAttempt.remaining_seconds !== null &&
      initialAttempt.remaining_seconds !== undefined
    ) {
      deadlineTimestampRef.current = Date.now() + Math.max(0, Number(initialAttempt.remaining_seconds)) * 1000
    }
  }, [initialAttempt])

  // Tải phiên làm bài khi reload (F5) hoặc khi chưa có initialAttempt
  useEffect(() => {
    if (initialAttempt || (!targetAttemptId && !targetExamId)) {
      return undefined
    }

    let isCancelled = false

    const requestPromise = targetAttemptId
      ? studentExamApi.getAttempt(targetAttemptId)
      : studentExamApi.start(targetExamId)

    requestPromise
      .then((res) => {
        if (isCancelled || !res?.data?.attempt) return
        applyAttemptPayload(res.data.attempt)
      })
      .catch((err) => {
        if (isCancelled) return
        const errorCode = err?.data?.error_code
        const completedId = err?.data?.data?.attempt_id || targetAttemptId
        if ((errorCode === 'Time Out' || errorCode === 'AttemptCompleted') && completedId) {
          studentExamApi
            .submitAttempt(completedId, { forceSubmit: true })
            .then((submitRes) => {
              if (!isCancelled && submitRes?.data?.result && onComplete) {
                onComplete(mapSubmittedResultToView(submitRes.data.result, user))
              }
            })
            .catch(() => {
              if (!isCancelled) {
                setLoadError(err?.message || 'Phiên làm bài đã kết thúc.')
              }
            })
          return
        }
        setLoadError(err?.message || 'Không thể tải đề thi.')
      })
      .finally(() => {
        if (!isCancelled) setIsLoading(false)
      })

    return () => {
      isCancelled = true
    }
  }, [applyAttemptPayload, initialAttempt, onComplete, targetAttemptId, targetExamId, user])

  // Đồng hồ đếm ngược theo deadline của server
  useEffect(() => {
    if (!attempt || deadlineTimestampRef.current === null || isInteractionLocked) {
      return undefined
    }

    const timer = window.setInterval(() => {
      const remaining = Math.max(
        0,
        Math.ceil((deadlineTimestampRef.current - Date.now()) / 1000)
      )
      setTimeLeft(remaining)

      if (remaining <= 0 && !autoSubmitTriggeredRef.current) {
        autoSubmitTriggeredRef.current = true
        window.clearInterval(timer)
        setIsInteractionLocked(true)
        setActionBanner('Đã hết thời gian làm bài. Hệ thống đang tự động thu bài...')
        submitToServer({ forceSubmit: true })
      }
    }, 1000)

    return () => window.clearInterval(timer)
  }, [attempt, isInteractionLocked, submitToServer])

  // Đồng bộ trạng thái ca thi định kỳ: nếu Giảng viên thu bài / kết thúc ca thi -> tự chuyển sang màn hình kết quả
  useEffect(() => {
    const currentAttemptId = attempt?.attempt_id || attempt?.id || propAttemptId
    if (!attempt || !currentAttemptId || isInteractionLocked || isSubmitting) {
      return undefined
    }

    let cancelled = false
    const pollTimer = window.setInterval(() => {
      if (cancelled || isSubmittingRef.current || autoSubmitTriggeredRef.current) {
        return
      }
      studentExamApi.getAttempt(currentAttemptId).catch((err) => {
        if (cancelled || autoSubmitTriggeredRef.current) return
        const errorCode = err?.data?.error_code
        if (errorCode === 'AttemptCompleted' || errorCode === 'Time Out' || errorCode === 'TimeOut') {
          autoSubmitTriggeredRef.current = true
          setIsInteractionLocked(true)
          setActionBanner(err?.message || 'Bài thi đã được thu. Đang hiển thị kết quả...')
          submitToServer({ forceSubmit: true })
        }
      })
    }, 8000)

    return () => {
      cancelled = true
      window.clearInterval(pollTimer)
    }
  }, [attempt, isInteractionLocked, isSubmitting, propAttemptId, submitToServer])

  const handleTimeoutFromAction = useCallback(
    (err, fallbackText) => {
      setIsInteractionLocked(true)
      setTimeLeft(0)
      setSyncStatus('error')
      setActionBanner(err?.message || fallbackText)

      if (!autoSubmitTriggeredRef.current) {
        autoSubmitTriggeredRef.current = true
        submitToServer({ forceSubmit: true })
      }
    },
    [submitToServer]
  )

  // Dọn bộ đếm debounce khi rời trang
  useEffect(() => {
    return () => {
      if (syncTimerRef.current !== null) {
        window.clearTimeout(syncTimerRef.current)
      }
    }
  }, [])

  // Tuần tự đồng bộ từng đáp án chưa lưu để không làm nghẽn hàng đợi HTTP khi thí sinh bấm nhanh
  const flushNextUnsyncedAnswer = useCallback(async () => {
    if (isSyncingAnswerRef.current || isSubmittingRef.current || isInteractionLocked || !attempt) {
      return
    }

    isSyncingAnswerRef.current = true
    setSyncStatus('saving')

    try {
      while (!isSubmittingRef.current) {
        const pendingEntries = Object.entries(unsyncedAnswersRef.current)
        if (pendingEntries.length === 0) {
          setSyncStatus('saved')
          break
        }

        const [rawQuestionId, optionId] = pendingEntries[0]
        const questionId = Number(rawQuestionId)

        const res = await studentExamApi.saveAnswer({
          attemptId: attempt.attempt_id || attempt.id,
          questionId,
          optionId,
        })

        if (unsyncedAnswersRef.current[questionId] === optionId) {
          delete unsyncedAnswersRef.current[questionId]
        }

        const serverRemaining = res?.data?.remaining_seconds
        if (serverRemaining !== null && serverRemaining !== undefined) {
          deadlineTimestampRef.current = computeDeadlineTimestamp(serverRemaining)
        }
      }
    } catch (err) {
      const errorCode = err?.data?.error_code

      if (errorCode === 'Time Out' || errorCode === 'TimeOut' || errorCode === 'AttemptCompleted') {
        handleTimeoutFromAction(err, 'Đã hết thời gian làm bài. Không chọn được câu hỏi nữa.')
        return
      }

      setSyncStatus('error')
      setActionBanner(err?.message || 'Không thể lưu đáp án. Vui lòng thử lại.')
    } finally {
      isSyncingAnswerRef.current = false
    }
  }, [attempt, handleTimeoutFromAction, isInteractionLocked])

  // UC-EXAM-01 / Sequence Diagram 1: Chọn đáp án câu hỏi (POST /api/answers)
  const handleSelectOption = (question, option) => {
    if (isInteractionLocked || isSubmitting || !attempt) {
      return
    }

    const questionId = question.question_id
    const currentOptionId = selectedAnswers[questionId] ?? null

    setActiveOrder(question.order)
    if (currentOptionId === option.id) {
      return
    }

    setSelectedAnswers((prev) => ({
      ...prev,
      [questionId]: option.id,
    }))
    unsyncedAnswersRef.current[questionId] = option.id
    setSyncStatus('saving')
    setActionBanner('')

    if (syncTimerRef.current !== null) {
      window.clearTimeout(syncTimerRef.current)
    }

    syncTimerRef.current = window.setTimeout(() => {
      syncTimerRef.current = null
      void flushNextUnsyncedAnswer()
    }, 250)
  }

  // UC-EXAM-02 / Sequence Diagram 2: Đánh dấu câu hỏi (POST /api/questions/bookmark)
  const handleToggleFlag = async (question) => {
    if (isInteractionLocked || isSubmitting || !attempt) {
      return
    }

    const questionId = question.question_id
    const previousFlag = Boolean(flaggedQuestions[questionId])
    const nextFlag = !previousFlag

    setFlaggedQuestions((prev) => ({
      ...prev,
      [questionId]: nextFlag,
    }))
    setSyncStatus('saving')
    setActionBanner('')

    try {
      const res = await studentExamApi.bookmarkQuestion({
        attemptId: attempt.attempt_id || attempt.id,
        questionId,
        isFlagged: nextFlag,
      })

      const confirmedFlag = Boolean(res?.data?.is_flagged ?? nextFlag)
      setFlaggedQuestions((prev) => ({
        ...prev,
        [questionId]: confirmedFlag,
      }))
      setSyncStatus('saved')
    } catch (err) {
      const errorCode = err?.data?.error_code
      setFlaggedQuestions((prev) => ({
        ...prev,
        [questionId]: previousFlag,
      }))

      if (errorCode === 'TimeOut' || errorCode === 'Time Out' || errorCode === 'AttemptCompleted') {
        handleTimeoutFromAction(err, 'Đã hết thời gian làm bài. Không đánh dấu được.')
        return
      }

      setSyncStatus('error')
      setActionBanner(err?.message || 'Không đánh dấu được câu hỏi. Vui lòng thử lại.')
    }
  }

  const handleScrollToQuestion = (orderNum) => {
    setActiveOrder(orderNum)
    const el = document.getElementById(`question-card-${orderNum}`)
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' })
    }
  }

  // UC-EXAM-04 / Sequence Diagram 3: Nộp bài chấm điểm (POST /api/exam-attempts/{attemptId}/submit)
  const handleRequestSubmit = () => {
    if (isSubmitting || !attempt) {
      return
    }

    const totalCount = questions.length
    const answered = Object.keys(selectedAnswers).length
    if (totalCount - answered > 0) {
      // Gọi trực tiếp POST /api/exam-attempts/{attemptId}/submit (force_submit = false)
      // để Backend kiểm tra nhánh [Có câu hỏi chưa chọn đáp án] và trả thông báo xác nhận.
      submitToServer({ forceSubmit: false })
      return
    }

    setConfirmPromptText(
      timeLeft !== null
        ? `Thời gian làm bài vẫn còn ${formatCountdown(timeLeft)}. Bạn đã hoàn thành tất cả câu hỏi, xác nhận nộp bài ngay?`
        : 'Bạn đã hoàn thành tất cả câu hỏi. Xác nhận nộp bài thi?'
    )
    setConfirmRequiresForce(false)
    setShowConfirmModal(true)
  }

  const handleConfirmSubmitModal = () => {
    submitToServer({ forceSubmit: confirmRequiresForce })
  }

  if (isLoading) {
    return (
      <main className="exam-take-canvas">
        <div style={{ padding: '80px 32px', textAlign: 'center', color: '#45464D', fontSize: '14px' }}>
          Đang tải đề thi và đồng bộ thời gian làm bài từ máy chủ...
        </div>
      </main>
    )
  }

  if (loadError || !attempt) {
    return (
      <main className="exam-take-canvas">
        <div style={{ padding: '64px 32px', maxWidth: '640px', textAlign: 'center' }}>
          <div
            style={{
              padding: '24px',
              background: '#FEF2F2',
              border: '1px solid #FECACA',
              borderRadius: '12px',
              color: '#991B1B',
              marginBottom: '16px',
              fontSize: '14px',
            }}
          >
            {loadError || 'Không tìm thấy dữ liệu bài thi.'}
          </div>
          {onBack && (
            <button type="button" className="btn-quit-exam" onClick={onBack} style={{ margin: '0 auto' }}>
              Quay về trang chủ
            </button>
          )}
        </div>
      </main>
    )
  }

  const totalQuestions = questions.length
  const answeredCount = questions.filter((q) => selectedAnswers[q.question_id] !== undefined).length
  const flaggedCount = questions.filter((q) => Boolean(flaggedQuestions[q.question_id])).length
  const unansweredCount = Math.max(0, totalQuestions - answeredCount)
  const progressPercent = totalQuestions > 0 ? (answeredCount / totalQuestions) * 100 : 0

  const syncLabel =
    syncStatus === 'saving'
      ? 'Đang lưu...'
      : syncStatus === 'error'
        ? 'Chưa đồng bộ'
        : 'Đã lưu'

  return (
    <main className="exam-take-canvas">
      {/* 1. Exam Sub-Header: Progress, Timer & Sync Status */}
      <div className="exam-sticky-subheader">
        <div className="exam-subheader-left">
          <span className="exam-badge-room">{attempt.room_code || exam?.room || 'ONLINE'}</span>
          <span className="exam-subheader-title" title={attempt.title}>
            {attempt.title}
          </span>
        </div>

        <div className="exam-subheader-center">
          {/* Đồng hồ đếm ngược */}
          <div className={`exam-timer-box ${timeLeft !== null && timeLeft < 300 ? 'warning' : ''}`}>
            <svg className="exam-timer-icon" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span className="exam-timer-digits">
              {timeLeft !== null ? formatCountdown(timeLeft) : 'Tự do'}
            </span>
          </div>

          {/* Thanh tiến độ làm bài */}
          <div className="exam-progress-wrap">
            <div className="exam-progress-labels">
              <span>Tiến độ</span>
              <span>{answeredCount}/{totalQuestions} câu</span>
            </div>
            <div className="exam-progress-bar-bg">
              <div
                className="exam-progress-bar-fill"
                style={{ width: `${progressPercent}%` }}
              ></div>
            </div>
          </div>
        </div>

        <div className="exam-subheader-right">
          <div
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              padding: '6px 10px',
              borderRadius: '8px',
              fontSize: '12px',
              fontWeight: 700,
              background: antiCheatState.count > 0 ? '#FEF2F2' : '#EFF4FF',
              color: antiCheatState.count > 0 ? '#DC2626' : '#0051D5',
              border: `1px solid ${antiCheatState.count > 0 ? '#FECACA' : '#D3E4FE'}`,
            }}
            title="Giám sát chống gian lận đang hoạt động (chụp màn hình & chuyển tab)"
          >
            <span>🛡️</span>
            <span>
              Vi phạm: {antiCheatState.count}/{attempt.max_violations ?? 5}
              {antiCheatState.penaltyPercent > 0 ? ` (-${antiCheatState.penaltyPercent}%)` : ''}
            </span>
          </div>

          <div
            className="exam-sync-status"
            style={
              syncStatus === 'error'
                ? { background: '#FEF2F2', borderColor: '#FECACA', color: '#B91C1C' }
                : undefined
            }
          >
            <span
              className="exam-sync-dot"
              style={syncStatus === 'error' ? { background: '#DC2626' } : undefined}
            ></span>
            <span>{syncLabel}</span>
          </div>

          <button type="button" className="btn-quit-exam" onClick={onBack} title="Rời phòng thi">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span>Thoát</span>
          </button>
        </div>
      </div>

      {actionBanner && (
        <div
          style={{
            width: '1216px',
            marginTop: '16px',
            padding: '12px 16px',
            background: '#FEF2F2',
            border: '1px solid #FECACA',
            borderRadius: '8px',
            color: '#991B1B',
            fontSize: '13px',
            fontWeight: 500,
            boxSizing: 'border-box',
          }}
        >
          {actionBanner}
        </div>
      )}

      {/* 2. Primary Canvas Grid: Split-screen architecture */}
      <div className="exam-split-grid">
        {/* CỘT TRÁI: DÒNG CÂU HỎI CUỘN LIÊN TỤC */}
        <section className="exam-question-stream">
          {questions.map((q) => {
            const isFlagged = Boolean(flaggedQuestions[q.question_id])
            const selectedOptionId = selectedAnswers[q.question_id]
            const isActive = activeOrder === q.order

            return (
              <article
                key={q.question_id}
                id={`question-card-${q.order}`}
                className={`exam-question-card ${isActive ? 'active' : ''} ${isFlagged ? 'flagged' : ''}`}
                onClick={() => setActiveOrder(q.order)}
              >
                {/* Thanh tiêu đề câu hỏi */}
                <div className="question-header-strip">
                  <div className="question-meta-tags">
                    <span className="tag-question-num">CÂU {q.order}</span>
                    <span className="tag-question-points">{Number(q.score || 1).toFixed(2)} ĐIỂM</span>
                    <span className="tag-question-type">ĐƠN LỰA CHỌN</span>
                  </div>

                  {/* Nút đặt cờ */}
                  <button
                    type="button"
                    className={`btn-flag-question ${isFlagged ? 'flagged' : 'neutral'}`}
                    disabled={isInteractionLocked || isSubmitting}
                    onClick={(e) => {
                      e.stopPropagation()
                      handleToggleFlag(q)
                    }}
                  >
                    <svg
                      width="14"
                      height="14"
                      fill={isFlagged ? '#BA1A1A' : 'none'}
                      viewBox="0 0 24 24"
                      stroke={isFlagged ? '#BA1A1A' : '#45464D'}
                    >
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                    </svg>
                    <span>{isFlagged ? 'Bỏ cờ' : 'Đặt cờ'}</span>
                  </button>
                </div>

                {/* Nội dung câu hỏi */}
                <div className="question-prompt-text">
                  <span>{q.content}</span>
                </div>

                {q.image && (
                  <div className="academic-diagram-container">
                    <img
                      src={q.image}
                      alt={`Hình minh họa câu ${q.order}`}
                      style={{ maxWidth: '100%', maxHeight: '280px', borderRadius: '6px' }}
                    />
                  </div>
                )}

                {/* Danh sách phương án trả lời */}
                <div className="question-options-group">
                  <div className="options-heading-sub">CHỌN MỘT ĐÁP ÁN ĐÚNG:</div>
                  {q.options.map((opt) => {
                    const isOptionSelected = selectedOptionId === opt.id

                    return (
                      <div
                        key={opt.id}
                        className={`option-item-row ${isOptionSelected ? 'selected' : ''}`}
                        style={isInteractionLocked ? { opacity: 0.7, cursor: 'not-allowed' } : undefined}
                        onClick={(e) => {
                          e.stopPropagation()
                          handleSelectOption(q, opt)
                        }}
                      >
                        <div className="option-left-content">
                          <div className="option-badge-key">{opt.key}</div>
                          <span className="option-label-text">{opt.content}</span>
                        </div>

                        <div className="option-radio-indicator">
                          {isOptionSelected && <div className="option-radio-dot-white"></div>}
                        </div>
                      </div>
                    )
                  })}
                </div>
              </article>
            )
          })}
        </section>

        {/* CỘT PHẢI: BẢNG MATRIX CÂU HỎI */}
        <aside className="exam-sticky-sidebar">
          <div className="sidebar-palette-card">
            <div className="palette-header-strip">
              <h3 className="palette-heading-text">Bảng câu hỏi</h3>
              <span className="palette-count-badge">{totalQuestions} CÂU</span>
            </div>

            <div className="palette-legend-grid">
              <div className="legend-item">
                <div className="legend-swatch answered"></div>
                <span>Đã làm ({answeredCount})</span>
              </div>
              <div className="legend-item">
                <div className="legend-swatch current"></div>
                <span>Đang xem</span>
              </div>
              <div className="legend-item">
                <div className="legend-swatch flagged"></div>
                <span>Đặt cờ ({flaggedCount})</span>
              </div>
              <div className="legend-item">
                <div className="legend-swatch unanswered"></div>
                <span>Chưa làm ({unansweredCount})</span>
              </div>
            </div>

            <div className="palette-50-grid">
              {questions.map((q) => {
                const isAnswered = selectedAnswers[q.question_id] !== undefined
                const isFlag = Boolean(flaggedQuestions[q.question_id])
                const isCurrent = activeOrder === q.order

                let stateClass = 'unanswered'
                if (isCurrent) {
                  stateClass = 'current'
                } else if (isAnswered) {
                  stateClass = 'answered'
                }

                return (
                  <button
                    key={q.question_id}
                    type="button"
                    className={`palette-num-btn ${stateClass}`}
                    onClick={() => handleScrollToQuestion(q.order)}
                    title={`Câu ${q.order}: ${isAnswered ? 'Đã làm' : 'Chưa làm'}${isFlag ? ' • Đang đặt cờ' : ''}`}
                  >
                    <span>{q.order < 10 ? `0${q.order}` : q.order}</span>
                    {isFlag && <span className="palette-flag-dot"></span>}
                  </button>
                )
              })}
            </div>

            <button
              type="button"
              className="btn-submit-exam-primary"
              disabled={isSubmitting || isInteractionLocked}
              onClick={handleRequestSubmit}
            >
              <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>{isSubmitting ? 'ĐANG NỘP BÀI...' : 'NỘP BÀI'}</span>
            </button>
          </div>
        </aside>
      </div>

      {/* Modal xác nhận nộp bài */}
      {showConfirmModal && (
        <div className="modal-overlay" onClick={() => !isSubmitting && setShowConfirmModal(false)}>
          <div className="submit-confirm-modal" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header-row">
              <div className="modal-icon-circle">
                <svg width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
              </div>
              <div>
                <h4 className="modal-title">Xác nhận nộp bài thi?</h4>
                <p style={{ margin: '4px 0 0', fontSize: '13px', color: '#64748B' }}>
                  {confirmPromptText}
                </p>
              </div>
            </div>

            <div className="modal-summary-grid">
              <div className="modal-stat-box">
                <span className="stat-num" style={{ color: '#0051D5' }}>{answeredCount}</span>
                <span className="stat-label">Đã trả lời</span>
              </div>
              <div className="modal-stat-box">
                <span className="stat-num" style={{ color: '#E11D48' }}>{unansweredCount}</span>
                <span className="stat-label">Chưa trả lời</span>
              </div>
              <div className="modal-stat-box">
                <span className="stat-num" style={{ color: '#D97706' }}>{flaggedCount}</span>
                <span className="stat-label">Đang đặt cờ</span>
              </div>
            </div>

            <div className="modal-actions-row">
              <button
                type="button"
                className="btn-modal-cancel"
                disabled={isSubmitting}
                onClick={() => setShowConfirmModal(false)}
              >
                Tiếp tục làm bài
              </button>
              <button
                type="button"
                className="btn-modal-confirm"
                disabled={isSubmitting}
                onClick={handleConfirmSubmitModal}
              >
                {isSubmitting ? 'Đang chấm điểm...' : 'Xác nhận nộp bài'}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Lá chắn chống gian lận (chụp màn hình, chuyển tab, màn hình đen 0ms + watermark) */}
      <AntiCheatShield
        enabled={!isInteractionLocked && Boolean(attempt)}
        examResultId={attempt?.attempt_id || attempt?.id || null}
        maxViolations={attempt?.max_violations ?? 5}
        initialViolations={attempt?.violation_count ?? 0}
        penaltyMode={attempt?.violation_penalty_mode || 'proportional'}
        autoSubmitOnViolation={attempt?.auto_submit_on_violation ?? true}
        fullScreenLock={Boolean(attempt?.full_screen_lock)}
        watermark={true}
        studentLabel={`${user?.name || 'Thí sinh'} • ${user?.student_code || user?.mssv || user?.email || 'EDUQUIZ'}`}
        onViolationChange={(info) => {
          setAntiCheatState({
            count: info.count,
            penaltyPercent: info.penaltyPercent || 0,
          })
        }}
        onForceLocked={() => {
          if (!autoSubmitTriggeredRef.current) {
            autoSubmitTriggeredRef.current = true
            setIsInteractionLocked(true)
            submitToServer({ forceSubmit: true })
          }
        }}
      />
    </main>
  )
}
