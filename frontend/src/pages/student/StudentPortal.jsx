import { useState } from 'react'
import Header from '../../components/student/Header'
import Sidebar from '../../components/student/Sidebar'
import Footer from '../../components/student/Footer'
import StudentDashboardPage from './StudentDashboardPage'
import ExamPreparationPage from './ExamPreparationPage'
import TakeExamPage from './TakeExamPage'
import ExamResultPage from './ExamResultPage'
import ExamHistoryPage from './ExamHistoryPage'
import StudentProfilePage from './StudentProfilePage'

const ACTIVE_ATTEMPT_STORAGE_KEY = 'eduquiz_active_attempt_id'

function readSavedAttemptId() {
  try {
    const raw = sessionStorage.getItem(ACTIVE_ATTEMPT_STORAGE_KEY)
    const parsed = raw ? Number(raw) : NaN
    return Number.isInteger(parsed) && parsed > 0 ? parsed : null
  } catch {
    return null
  }
}

function writeSavedAttemptId(attemptId) {
  try {
    if (attemptId) {
      sessionStorage.setItem(ACTIVE_ATTEMPT_STORAGE_KEY, String(attemptId))
    } else {
      sessionStorage.removeItem(ACTIVE_ATTEMPT_STORAGE_KEY)
    }
  } catch {
    // Ignore storage errors in private browsing mode
  }
}

export default function StudentPortal() {
  const isHistoryPath = typeof window !== 'undefined' && window.location.pathname.includes('/history')
  const isProfilePath = typeof window !== 'undefined' && window.location.pathname.includes('/profile')
  const initialSavedAttemptId = typeof window !== 'undefined' ? readSavedAttemptId() : null

  const initialPage = isProfilePath
    ? 'profile'
    : isHistoryPath
      ? 'history'
      : initialSavedAttemptId
        ? 'exam'
        : 'dashboard'

  const [currentPage, setCurrentPage] = useState(initialPage) // 'dashboard' | 'history' | 'profile' | 'prep' | 'exam' | 'result'
  const [selectedExam, setSelectedExam] = useState(null)
  const [activeAttempt, setActiveAttempt] = useState(null)
  const [activeAttemptId, setActiveAttemptId] = useState(initialSavedAttemptId)
  const [examResult, setExamResult] = useState(null)

  const handleNavChange = (navKey) => {
    if (navKey === 'home') {
      writeSavedAttemptId(null)
      setActiveAttempt(null)
      setActiveAttemptId(null)
      setCurrentPage('dashboard')
    } else if (navKey === 'history') {
      writeSavedAttemptId(null)
      setCurrentPage('history')
    } else if (navKey === 'profile') {
      writeSavedAttemptId(null)
      setCurrentPage('profile')
    }
  }

  const handleSelectExam = (exam) => {
    setSelectedExam(exam)
    setCurrentPage('prep')
  }

  const handleStartExam = (exam, attemptData = null) => {
    if (exam) {
      setSelectedExam(exam)
    }
    const nextAttemptId = attemptData?.attempt_id || attemptData?.id || exam?.in_progress_attempt_id || null
    setActiveAttempt(attemptData)
    setActiveAttemptId(nextAttemptId)
    writeSavedAttemptId(nextAttemptId)
    setCurrentPage('exam')
  }

  const handleCompleteExam = (resultData) => {
    writeSavedAttemptId(null)
    setActiveAttempt(null)
    setActiveAttemptId(null)
    setExamResult(resultData)
    setCurrentPage('result')
  }

  const handleRetakeExam = () => {
    if (selectedExam?.id) {
      setCurrentPage('prep')
      return
    }
    setCurrentPage('dashboard')
  }

  const handleBackToDashboard = () => {
    writeSavedAttemptId(null)
    setActiveAttempt(null)
    setActiveAttemptId(null)
    setCurrentPage('dashboard')
  }

  const handleViewHistoryResult = (exam) => {
    setExamResult({
      title: exam.title,
      roomCode: exam.roomCode,
      code: exam.examCode,
      totalScore: String(exam.score),
      maxScore: '10',
      correctCount: parseInt(exam.correctCount.split('/')[0], 10) || 18,
      totalQuestions: parseInt(exam.correctCount.split('/')[1], 10) || 40,
      timeSpent: exam.duration,
      submitTime: exam.date + ' • 10:15',
    })
    setCurrentPage('result')
  }

  return (
    <div style={{
      display: 'flex',
      justifyContent: 'center',
      width: '100%',
      minHeight: '100vh',
      background: 'linear-gradient(0deg, #F8F9FF, #F8F9FF), #FFFFFF'
    }}>
      {/* Khung Desktop 1280px chuẩn Figma */}
      <div style={{
        position: 'relative',
        width: '1280px',
        minHeight: '100vh',
        background: 'linear-gradient(0deg, #F8F9FF, #F8F9FF), #FFFFFF',
        display: 'flex',
        flexDirection: 'column',
        boxShadow: '0 4px 30px rgba(0, 0, 0, 0.04)'
      }}>

        {/* 1. Header sinh viên (hiển thị ở dashboard, history, profile, prep, exam) */}
        {currentPage !== 'result' && (
          <Header
            onLogoClick={handleBackToDashboard}
            onProfileClick={() => handleNavChange('profile')}
          />
        )}

        {/* 2. Nội dung các màn hình sinh viên */}
        {currentPage === 'dashboard' && (
          <div style={{ display: 'flex', flexDirection: 'row', width: '100%', flex: 1 }}>
            <Sidebar activeNav="home" onNavChange={handleNavChange} />
            <StudentDashboardPage onSelectExam={handleSelectExam} />
          </div>
        )}

        {currentPage === 'history' && (
          <div style={{ display: 'flex', flexDirection: 'row', width: '100%', flex: 1 }}>
            <Sidebar activeNav="history" onNavChange={handleNavChange} />
            <ExamHistoryPage onViewResult={handleViewHistoryResult} />
          </div>
        )}

        {currentPage === 'profile' && (
          <div style={{ display: 'flex', flexDirection: 'row', width: '100%', flex: 1 }}>
            <Sidebar activeNav="profile" onNavChange={handleNavChange} />
            <StudentProfilePage />
          </div>
        )}

        {currentPage === 'prep' && (
          <div style={{ display: 'flex', flexDirection: 'column', width: '100%', flex: 1 }}>
            <ExamPreparationPage
              exam={selectedExam}
              onBack={handleBackToDashboard}
              onStartExam={handleStartExam}
            />
            <Footer />
          </div>
        )}

        {currentPage === 'exam' && (
          <div style={{ display: 'flex', flexDirection: 'column', width: '100%', flex: 1 }}>
            <TakeExamPage
              exam={selectedExam}
              initialAttempt={activeAttempt}
              attemptId={activeAttemptId}
              onBack={handleBackToDashboard}
              onComplete={handleCompleteExam}
            />
            <Footer />
          </div>
        )}

        {currentPage === 'result' && (
          <div style={{ display: 'flex', flexDirection: 'column', width: '100%', flex: 1 }}>
            <ExamResultPage
              exam={examResult || selectedExam}
              onBack={handleBackToDashboard}
              onRetake={handleRetakeExam}
            />
          </div>
        )}

      </div>
    </div>
  )
}
