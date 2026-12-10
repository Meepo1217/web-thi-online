import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import QuestionDetailActionBar from './QuestionDetailActionBar';
import QuestionStemCard from './QuestionStemCard';
import QuestionAnswerOptions from './QuestionAnswerOptions';
import QuestionDetailedSolution from './QuestionDetailedSolution';
import QuestionMetaCard from './QuestionMetaCard';
import QuestionPerformanceCard from './QuestionPerformanceCard';
import QuestionExamUsageCard from './QuestionExamUsageCard';
import QuestionDeleteModal from '../question-delete/QuestionDeleteModal';
import { QUESTION_DETAIL_DATA } from './questionDetailData';
import { questionService } from '../../../../services/questionService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './question-detail.css';

const DIFF_LABELS = { easy: 'Nhận biết (Dễ)', medium: 'Thông hiểu (TB)', hard: 'Vận dụng cao (Khó)' };
const LETTERS = ['A', 'B', 'C', 'D'];

/**
 * QuestionDetail - Màn hình 3: Chi tiết câu hỏi
 * Hiển thị toàn diện câu hỏi, các lựa chọn, đáp án chính xác,
 * bản vẽ đồ thị SVG khoa học, lời giải chi tiết 3 bước, mẹo giải nhanh,
 * thống kê hiệu suất học thuật và đề thi liên quan.
 */
export default function QuestionDetail() {
  const { questionId } = useParams();
  const navigate = useNavigate();

  const [question, setQuestion] = useState(QUESTION_DETAIL_DATA);
  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
  const [isDeleting, setIsDeleting] = useState(false);

  useEffect(() => {
    if (!questionId || !/^\d+$/.test(String(questionId))) return;
    questionService
      .getQuestionDetail(questionId)
      .then((res) => {
        const q = res?.data;
        if (!q) return;
        const answers = Array.isArray(q.answers) ? q.answers : [];
        const totalAttempts = q.student_answers_count ?? 0;
        const correctAttempts = q.correct_answers_count ?? 0;
        const correctRate = totalAttempts > 0 ? Math.round((correctAttempts / totalAttempts) * 100) : 0;

        setQuestion((prev) => ({
          ...prev,
          id: q.id,
          code: `Q-${String(q.id).padStart(4, '0')}`,
          subjectId: q.subject_id,
          subject: q.subject?.name || prev.subject,
          chapter: q.chapter?.name || 'Chưa phân chương',
          bloom: DIFF_LABELS[q.difficulty] || q.difficulty,
          title: q.content,
          stem: q.content,
          content: q.content,
          options: answers.map((ans, idx) => ({
            id: ans.id,
            key: LETTERS[idx] || String(idx + 1),
            letter: LETTERS[idx] || String(idx + 1),
            text: ans.content,
            content: ans.content,
            isCorrect: Boolean(ans.is_correct),
          })),
          steps: q.explanation ? [{ step: 1, title: 'Lời giải chi tiết', content: q.explanation }] : [],
          stats: {
            ...prev.stats,
            correctRate,
            totalAttempts,
            examUsageCount: q.exam_questions_count ?? 0,
          },
        }));
      })
      .catch(() => {});
  }, [questionId]);

  // Xử lý các hành động
  const handleHistoryClick = () => {
    alert(`Lịch sử cập nhật của câu hỏi ${question.code}`);
  };

  const handleDeleteClick = () => {
    setIsDeleteModalOpen(true);
  };

  const handleConfirmDelete = async () => {
    setIsDeleting(true);
    try {
      await questionService.deleteQuestion(question.id || questionId);
      setIsDeleteModalOpen(false);
      alert(`Đã xóa câu hỏi ${question.code} thành công.`);
      navigate(question.subjectId ? `/teacher/questions/${question.subjectId}/list` : '/teacher/questions');
    } catch (error) {
      setIsDeleteModalOpen(false);
      alert(getApiErrorMessage(error, 'Không thể xóa câu hỏi này.'));
    } finally {
      setIsDeleting(false);
    }
  };

  const handleEditClick = () => {
    navigate(`/teacher/questions/edit/${question.id || questionId}`);
  };

  const handleViewAllExams = () => {
    alert(`Mở danh sách toàn bộ các kỳ thi và đề kiểm tra đã sử dụng câu hỏi ${question.code}`);
  };

  return (
    <div className="qd-page-container">
      {/* 1. Minimalist Contextual Action Bar */}
      <QuestionDetailActionBar
        question={question}
        onHistoryClick={handleHistoryClick}
        onDeleteClick={handleDeleteClick}
        onEditClick={handleEditClick}
      />

      {/* 2. Primary Assessment Layout (2 Columns Grid) */}
      <div className="qd-primary-layout">
        {/* Left Column: Core Question Canvas (8 Cols) */}
        <div className="qd-left-column">
          {/* Question Stem Card with Scientific SVG Graph */}
          <QuestionStemCard question={question} />

          {/* Answer Options Card */}
          <QuestionAnswerOptions options={question.options} />

          {/* Detailed Solution & Step-by-step logic */}
          <QuestionDetailedSolution
            steps={question.steps}
            quickTip={question.quickTip}
          />
        </div>

        {/* Right Column: Metadata & Performance Analytics (4 Cols) */}
        <div className="qd-right-column">
          {/* Academic Information Card */}
          <QuestionMetaCard question={question} />

          {/* Performance Statistics Card */}
          <QuestionPerformanceCard stats={question.stats} />

          {/* Usage in Exams Card */}
          <QuestionExamUsageCard
            examUsages={question.examUsages}
            onViewAllExams={handleViewAllExams}
          />
        </div>
      </div>

      {/* Popup xác nhận xóa câu hỏi */}
      <QuestionDeleteModal
        isOpen={isDeleteModalOpen}
        question={question}
        onConfirm={handleConfirmDelete}
        onCancel={() => setIsDeleteModalOpen(false)}
        isDeleting={isDeleting}
      />
    </div>
  );
}
