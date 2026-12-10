import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useParams, useLocation, useNavigate } from 'react-router-dom';
import ExamDetailHeader from './ExamDetailHeader';
import ExamQuestionItem from './ExamQuestionItem';
import ExamMatrixSidebar from './ExamMatrixSidebar';
import QuestionDeleteModal from '../../question-bank/question-delete/QuestionDeleteModal';
import {
  EXAM_DETAIL_INFO,
  EXAM_BLOOM_DISTRIBUTION,
  INITIAL_EXAM_QUESTIONS,
  generateAdditionalExamQuestion,
} from './examDetailData';
import { examService } from '../../../../services/examService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './exam-detail.css';
import '../../question-bank/question-delete/question-delete.css';

const DIFF_META = {
  easy: { bloomId: 'nhan-biet', bloomLabel: 'NHẬN BIẾT (DỄ)' },
  medium: { bloomId: 'thong-hieu', bloomLabel: 'THÔNG HIỂU (TB)' },
  hard: { bloomId: 'van-dung-cao', bloomLabel: 'VẬN DỤNG CAO (KHÓ)' },
};
const OPTION_KEYS = ['A', 'B', 'C', 'D'];

function mapApiExamQuestion(q, idx) {
  const diff = DIFF_META[q.difficulty] || DIFF_META.medium;
  const answers = Array.isArray(q.answers)
    ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
    : [];

  return {
    id: idx + 1,
    questionId: q.id,
    score: q.exam_score ?? 1,
    order: q.exam_order ?? idx + 1,
    numberLabel: `Câu ${idx + 1}`,
    bloomId: diff.bloomId,
    bloomLabel: diff.bloomLabel,
    points: `${q.exam_score ?? 1} điểm`,
    chapterId: q.chapter_id ? String(q.chapter_id) : 'all',
    chapterName: q.chapter?.name || 'Chưa phân chương',
    hasGraph: false,
    stemParts: [{ text: q.content, isMath: false }],
    options: answers.map((ans, i) => ({
      id: ans.id,
      key: OPTION_KEYS[i] || String(i + 1),
      text: ans.content,
      isCorrect: Boolean(ans.is_correct),
    })),
  };
}

/**
 * ExamDetail - Màn hình Chi tiết đề thi (Nội dung bên trong TeacherLayout <Outlet />)
 * Routes: /teacher/exams/detail/:examId | /teacher/exams/:subjectId/detail/:examId
 */
export default function ExamDetail() {
  const { subjectId, examId } = useParams();
  const location = useLocation();
  const navigate = useNavigate();

  const passedExam = location.state?.exam;
  const [apiExam, setApiExam] = useState(null);
  const [questions, setQuestions] = useState([]);
  const [activeChapter, setActiveChapter] = useState('all');
  const [activeBloom, setActiveBloom] = useState('all');
  const [focusedQuestionId, setFocusedQuestionId] = useState(1);

  const [removeModal, setRemoveModal] = useState({
    isOpen: false,
    question: null,
  });

  const fetchExamDetail = useCallback(async () => {
    if (!examId || !/^\d+$/.test(String(examId))) return;
    try {
      const res = await examService.getExamDetail(examId);
      const data = res?.data;
      if (!data) return;
      setApiExam(data);
      const loadedQuestions = Array.isArray(data.questions) ? data.questions : [];
      setQuestions(loadedQuestions.map(mapApiExamQuestion));
    } catch {
      // Giữ dữ liệu hiện có nếu không gọi được
    }
  }, [examId]);

  useEffect(() => {
    fetchExamDetail();
  }, [fetchExamDetail]);

  const examInfo = useMemo(() => {
    const source = apiExam || passedExam;
    if (!source) {
      return {
        ...EXAM_DETAIL_INFO,
        code: examId ? `MÃ ĐỀ: ${examId}` : EXAM_DETAIL_INFO.code,
      };
    }

    const qCount = apiExam ? apiExam.total_questions : passedExam?.questionCount;
    const dur = apiExam ? `${apiExam.duration} phút` : passedExam?.duration;

    return {
      ...EXAM_DETAIL_INFO,
      id: source.id || EXAM_DETAIL_INFO.id,
      title: source.title || EXAM_DETAIL_INFO.title,
      code: source.code ? `MÃ ĐỀ: ${String(source.code).replace('#', '')}` : EXAM_DETAIL_INFO.code,
      metrics: EXAM_DETAIL_INFO.metrics.map((m) => {
        if (m.id === 'total-questions' && qCount !== undefined) {
          return { ...m, value: `${qCount} câu` };
        }
        if (m.id === 'duration' && dur) {
          return { ...m, value: dur };
        }
        return m;
      }),
    };
  }, [apiExam, passedExam, examId]);

  const totalQuestions = apiExam ? questions.length : (passedExam?.questionCount || EXAM_DETAIL_INFO.totalQuestions);

  // Lọc danh sách câu hỏi theo chương & mức độ Bloom
  const filteredQuestions = useMemo(() => {
    return questions.filter((q) => {
      const matchChapter = activeChapter === 'all' || q.chapterId === activeChapter;
      const matchBloom = activeBloom === 'all' || q.bloomId === activeBloom;
      return matchChapter && matchBloom;
    });
  }, [questions, activeChapter, activeBloom]);

  // Tải thêm tối đa 10 câu hỏi tiếp theo
  const handleLoadMore = () => {
    setQuestions((prev) => {
      const currentLen = prev.length;
      if (currentLen >= totalQuestions) return prev;
      const targetLen = Math.min(totalQuestions, currentLen + 10);
      const extra = [];
      for (let i = currentLen + 1; i <= targetLen; i += 1) {
        extra.push(generateAdditionalExamQuestion(i));
      }
      return [...prev, ...extra];
    });
  };

  // Hiển thị toàn bộ câu hỏi trong đề
  const handleShowAll = () => {
    setQuestions((prev) => {
      const currentLen = prev.length;
      if (currentLen >= totalQuestions) return prev;
      const extra = [];
      for (let i = currentLen + 1; i <= totalQuestions; i += 1) {
        extra.push(generateAdditionalExamQuestion(i));
      }
      return [...prev, ...extra];
    });
  };

  // Nhảy nhanh tới câu hỏi khi bấm ô trên Bảng câu hỏi (50 ô)
  const handleSelectQuestionNumber = (num) => {
    setActiveChapter('all');
    setActiveBloom('all');
    setFocusedQuestionId(num);

    if (num > questions.length) {
      setQuestions((prev) => {
        const extra = [];
        for (let i = prev.length + 1; i <= num; i += 1) {
          extra.push(generateAdditionalExamQuestion(i));
        }
        return [...prev, ...extra];
      });
    }

    setTimeout(() => {
      const el = document.getElementById(`exam-question-${num}`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, 60);
  };

  // Xác nhận gỡ câu hỏi khỏi đề (đồng bộ lên API nếu là đề thật)
  const handleConfirmRemove = async () => {
    if (removeModal.question?.id) {
      const remaining = questions.filter((q) => q.id !== removeModal.question.id);
      if (apiExam?.id) {
        try {
          await examService.syncQuestions(
            apiExam.id,
            remaining.map((q, idx) => ({
              question_id: q.questionId,
              score: q.score || 1,
              order: idx + 1,
            }))
          );
          await fetchExamDetail();
        } catch (error) {
          alert(getApiErrorMessage(error, 'Không thể gỡ câu hỏi khỏi đề thi.'));
        }
      } else {
        setQuestions(remaining);
      }
    }
    setRemoveModal({ isOpen: false, question: null });
  };

  const remainingToLoad = Math.max(0, totalQuestions - questions.length);
  const nextBatchEnd = Math.min(totalQuestions, questions.length + 10);
  const backPath = `/teacher/exams/${subjectId || 'math'}/list`;

  return (
    <div className="ed-page-wrapper">
      <div className="ed-page-container">
        {/* 1. Top In-Page Action & Navigation Bar */}
        <ExamDetailHeader
          exam={examInfo}
          backPath={backPath}
          onEditExam={() =>
            navigate(`/teacher/exams/${subjectId || 'math'}/edit/${examInfo.id || 'EXAM-12-001'}`, {
              state: { exam: examInfo },
            })
          }
          onExportExam={() => alert(`Xuất đề thi ${examInfo.code} ra định dạng PDF / Word`)}
        />

        {/* 3. Main Asymmetric Workspace: 8 Cols Question Feed & 4 Cols Sticky Matrix Palette */}
        <div className="ed-workspace-grid">
          {/* LEFT: Continuous Question List (8 Cols) */}
          <div className="ed-questions-feed">
            {filteredQuestions.length > 0 ? (
              filteredQuestions.map((question) => (
                <ExamQuestionItem
                  key={question.id}
                  question={question}
                  isFocused={focusedQuestionId === question.id}
                  onEditQuestion={(q) => navigate(`/teacher/questions/edit/MATH-12-00${q.id}`)}
                  onRemoveQuestion={(q) => setRemoveModal({ isOpen: true, question: q })}
                />
              ))
            ) : (
              <div className="ed-empty-box">
                <p className="ed-empty-title">Không có câu hỏi nào khớp với bộ lọc hiện tại</p>
                <button
                  type="button"
                  className="ed-btn ed-btn-soft"
                  onClick={() => {
                    setActiveChapter('all');
                    setActiveBloom('all');
                  }}
                >
                  Đặt lại bộ lọc
                </button>
              </div>
            )}

            {/* Bottom Pagination & Load Indicator */}
            <div className="ed-bottom-load-bar">
              <span className="ed-load-status-text">
                Đang hiển thị {filteredQuestions.length} trên tổng số {totalQuestions} câu hỏi của đề thi
              </span>

              {remainingToLoad > 0 && (
                <div className="ed-load-actions">
                  <button
                    type="button"
                    className="ed-load-btn ed-load-btn-soft"
                    onClick={handleLoadMore}
                  >
                    Tải thêm câu hỏi tiếp theo (Câu {questions.length + 1} - {nextBatchEnd})
                  </button>

                  <button
                    type="button"
                    className="ed-load-btn ed-load-btn-primary"
                    onClick={handleShowAll}
                  >
                    Hiển thị tất cả {totalQuestions} câu
                  </button>
                </div>
              )}
            </div>
          </div>

          {/* RIGHT: Sticky Question Palette & Exam Matrix (4 Cols) */}
          <ExamMatrixSidebar
            totalQuestions={totalQuestions}
            loadedCount={questions.length}
            activeQuestionIds={focusedQuestionId === 1 ? [1, 2] : [focusedQuestionId]}
            bloomDistribution={EXAM_BLOOM_DISTRIBUTION}
            specs={examInfo.specs}
            onSelectQuestionNumber={handleSelectQuestionNumber}
          />
        </div>
      </div>

      {/* Modal xác nhận gỡ câu hỏi */}
      <QuestionDeleteModal
        isOpen={removeModal.isOpen}
        question={
          removeModal.question
            ? {
                code: `${examInfo.id}-Q${removeModal.question.id}`,
                linkedExamsCount: 1,
                studentSubmissionsCount: '0',
              }
            : { code: 'Q1' }
        }
        onConfirm={handleConfirmRemove}
        onCancel={() => setRemoveModal({ isOpen: false, question: null })}
      />
    </div>
  );
}
