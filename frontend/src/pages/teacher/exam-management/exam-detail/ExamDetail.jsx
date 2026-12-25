import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useParams, useLocation, useNavigate } from 'react-router-dom';
import ExamDetailHeader from './ExamDetailHeader';
import ExamQuestionItem from './ExamQuestionItem';
import ExamMatrixSidebar from './ExamMatrixSidebar';
import QuestionDeleteModal from '../../question-bank/question-delete/QuestionDeleteModal';
import ExportExamModal from '../exam-edit/ExportExamModal';
import { examService } from '../../../../services/examService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import './exam-detail.css';
import '../../question-bank/question-delete/question-delete.css';

const DIFF_META = {
  easy: { bloomId: 'nhan-biet', bloomLabel: 'DỄ (NHẬN BIẾT)', color: '#059669' },
  medium: { bloomId: 'thong-hieu', bloomLabel: 'TRUNG BÌNH (THÔNG HIỂU)', color: '#0051D5' },
  hard: { bloomId: 'van-dung-cao', bloomLabel: 'KHÓ (VẬN DỤNG)', color: '#DC2626' },
};

const STATUS_LABELS = {
  published: 'SẴN SÀNG',
  archived: 'LƯU TRỮ',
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
    difficulty: q.difficulty || 'medium',
    score: q.exam_score ?? 1,
    order: q.exam_order ?? idx + 1,
    numberLabel: `Câu ${idx + 1}`,
    bloomId: diff.bloomId,
    bloomLabel: diff.bloomLabel,
    points: `${q.exam_score ?? 1} điểm`,
    chapterId: q.chapter_id ? String(q.chapter_id) : 'all',
    chapterName: q.chapter?.name || 'Không phân chương',
    imageUrl: q.image_url || null,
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
 * ExamDetail - Màn hình Chi tiết đề thi nối 100% dữ liệu thật từ API
 */
export default function ExamDetail() {
  const { subjectId, examId } = useParams();
  const location = useLocation();
  const navigate = useNavigate();
  const portalPrefix = usePortalPrefix();

  const passedExam = location.state?.exam;
  const [apiExam, setApiExam] = useState(null);
  const [questions, setQuestions] = useState([]);
  const [isLoading, setIsLoading] = useState(true);
  const [focusedQuestionId, setFocusedQuestionId] = useState(1);

  const [removeModal, setRemoveModal] = useState({
    isOpen: false,
    question: null,
  });
  const [isExportModalOpen, setIsExportModalOpen] = useState(false);

  const fetchExamDetail = useCallback(async () => {
    if (!examId || !/^\d+$/.test(String(examId))) {
      setIsLoading(false);
      return;
    }
    setIsLoading(true);
    try {
      const res = await examService.getExamDetail(examId);
      const data = res?.data;
      if (!data) return;
      setApiExam(data);
      const loadedQuestions = Array.isArray(data.questions) ? data.questions : [];
      setQuestions(loadedQuestions.map(mapApiExamQuestion));
    } catch (error) {
      alert(getApiErrorMessage(error, 'Không thể tải chi tiết đề thi.'));
    } finally {
      setIsLoading(false);
    }
  }, [examId]);

  useEffect(() => {
    fetchExamDetail();
  }, [fetchExamDetail]);

  const totalQuestions = questions.length || apiExam?.total_questions || 0;

  const bloomDistribution = useMemo(() => {
    const counts = { easy: 0, medium: 0, hard: 0 };
    questions.forEach((q) => {
      if (counts[q.difficulty] !== undefined) {
        counts[q.difficulty] += 1;
      } else {
        counts.medium += 1;
      }
    });
    const total = questions.length || 1;
    return [
      {
        id: 'easy',
        label: `Dễ: ${counts.easy} câu (${Math.round((counts.easy / total) * 100)}%)`,
        percent: questions.length > 0 ? Math.round((counts.easy / total) * 100) : 0,
        color: '#059669',
      },
      {
        id: 'medium',
        label: `Trung bình: ${counts.medium} câu (${Math.round((counts.medium / total) * 100)}%)`,
        percent: questions.length > 0 ? Math.round((counts.medium / total) * 100) : 0,
        color: '#0051D5',
      },
      {
        id: 'hard',
        label: `Khó: ${counts.hard} câu (${Math.round((counts.hard / total) * 100)}%)`,
        percent: questions.length > 0 ? Math.round((counts.hard / total) * 100) : 0,
        color: '#DC2626',
      },
    ];
  }, [questions]);

  const examInfo = useMemo(() => {
    const source = apiExam || passedExam || {};
    const subjectLabel = apiExam?.subject
      ? apiExam.subject.code
        ? `${apiExam.subject.code} - ${apiExam.subject.name}`
        : apiExam.subject.name
      : 'Chưa phân môn';
    const durationVal = apiExam?.duration ?? passedExam?.durationMinutes ?? 45;
    const passScore = apiExam?.pass_score ?? 5;
    const statusText = STATUS_LABELS[apiExam?.status || passedExam?.status] || 'SẴN SÀNG';
    const updatedDate = apiExam?.updated_at
      ? `Cập nhật: ${new Date(apiExam.updated_at).toLocaleDateString('vi-VN')}`
      : '';

    return {
      id: source.id || examId,
      title: source.title || (isLoading ? 'Đang tải đề thi...' : 'Chi tiết đề thi'),
      code: source.code ? `MÃ ĐỀ: ${String(source.code).replace('#', '')}` : `MÃ ĐỀ: ${examId || ''}`,
      statusText,
      subject: subjectLabel,
      academicYear: `Thời gian: ${durationVal} phút`,
      updatedAt: updatedDate || `${totalQuestions} câu hỏi`,
      specs: [
        { label: 'Môn học', value: subjectLabel },
        { label: 'Số câu hỏi', value: `${totalQuestions} câu`, isHighlight: true },
        { label: 'Thời gian làm bài', value: `${durationVal} phút` },
        { label: 'Điểm đạt', value: `${passScore} / 10` },
        { label: 'Trộn câu / đáp án', value: 'Mặc định bật', isHighlight: true },
        { label: 'Người tạo', value: apiExam?.creator?.name || 'Giảng viên' },
      ],
    };
  }, [apiExam, passedExam, examId, isLoading, totalQuestions]);

  const handleSelectQuestionNumber = (num) => {
    setFocusedQuestionId(num);
    setTimeout(() => {
      const el = document.getElementById(`exam-question-${num}`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, 60);
  };

  const handleConfirmRemove = async () => {
    if (removeModal.question?.questionId && apiExam?.id) {
      const remaining = questions.filter((q) => q.questionId !== removeModal.question.questionId);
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
    }
    setRemoveModal({ isOpen: false, question: null });
  };

  const resolvedSubjectId = subjectId || apiExam?.subject_id;
  const backPath = resolvedSubjectId ? `${portalPrefix}/exams/${resolvedSubjectId}/list` : `${portalPrefix}/exams`;

  return (
    <div className="ed-page-wrapper">
      <div className="ed-page-container">
        {/* 1. Top In-Page Action & Navigation Bar */}
        <ExamDetailHeader
          exam={examInfo}
          backPath={backPath}
          onEditExam={() =>
            navigate(
              resolvedSubjectId
                ? `${portalPrefix}/exams/${resolvedSubjectId}/edit/${examInfo.id}`
                : `${portalPrefix}/exams/edit/${examInfo.id}`,
              { state: { exam: apiExam || examInfo } }
            )
          }
          onExportExam={() => setIsExportModalOpen(true)}
        />

        {/* 2. Main Asymmetric Workspace: 8 Cols Question Feed & 4 Cols Sticky Matrix Palette */}
        <div className="ed-workspace-grid">
          {/* LEFT: Continuous Question List (8 Cols) */}
          <div className="ed-questions-feed">
            {isLoading ? (
              <div className="ed-empty-box">
                <p className="ed-empty-title">Đang tải danh sách câu hỏi trong đề thi...</p>
              </div>
            ) : questions.length > 0 ? (
              questions.map((question) => (
                <ExamQuestionItem
                  key={question.questionId || question.id}
                  question={question}
                  isFocused={focusedQuestionId === question.id}
                  onEditQuestion={(q) => navigate(`${portalPrefix}/questions/edit/${q.questionId}`)}
                  onRemoveQuestion={(q) => setRemoveModal({ isOpen: true, question: q })}
                />
              ))
            ) : (
              <div className="ed-empty-box">
                <p className="ed-empty-title">Đề thi này chưa có câu hỏi nào.</p>
              </div>
            )}

            <div className="ed-bottom-load-bar">
              <span className="ed-load-status-text">
                Đang hiển thị {questions.length} trên tổng số {totalQuestions} câu hỏi của đề thi
              </span>
            </div>
          </div>

          {/* RIGHT: Sticky Question Palette & Exam Matrix (4 Cols) */}
          <ExamMatrixSidebar
            totalQuestions={totalQuestions}
            loadedCount={questions.length}
            activeQuestionIds={[focusedQuestionId]}
            bloomDistribution={bloomDistribution}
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
                code: `Q-${String(removeModal.question.questionId).padStart(4, '0')}`,
                linkedExamsCount: 1,
                studentSubmissionsCount: '0',
              }
            : { code: 'Q1' }
        }
        onConfirm={handleConfirmRemove}
        onCancel={() => setRemoveModal({ isOpen: false, question: null })}
      />

      {/* Modal Xuất đề thi ra Word / Excel (nhiều mã đề) */}
      <ExportExamModal
        isOpen={isExportModalOpen}
        onClose={() => setIsExportModalOpen(false)}
        exam={{ id: examInfo.id || examId, code: examInfo.code, title: examInfo.title }}
      />
    </div>
  );
}
