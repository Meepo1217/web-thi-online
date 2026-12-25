import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import CreateHeaderActionBar from '../question-create/CreateHeaderActionBar';
import CreateStemEditor from '../question-create/CreateStemEditor';
import CreateAnswerOptions from '../question-create/CreateAnswerOptions';
import CreateSolutionEditor from '../question-create/CreateSolutionEditor';
import CreateTaxonomyPanel from '../question-create/CreateTaxonomyPanel';
import QuestionDeleteModal from '../question-delete/QuestionDeleteModal';
import { IconEdit, IconTrash } from '../../../../components/ui/icons';
import { questionService } from '../../../../services/questionService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import '../question-create/question-create.css';

const LETTERS = ['A', 'B', 'C', 'D'];

/**
 * QuestionDetail - Màn hình Chi tiết câu hỏi (dùng chung giao diện chuẩn với Thêm câu hỏi)
 */
export default function QuestionDetail() {
  const { questionId } = useParams();
  const navigate = useNavigate();
  const portalPrefix = usePortalPrefix();

  const [question, setQuestion] = useState({
    id: questionId || '',
    code: questionId ? `Q-${String(questionId).padStart(4, '0')}` : '',
    subjectId: null,
    subjectLabel: '',
    chapterLabel: '',
    stem: '',
    imageUrl: null,
    imageName: '',
    options: LETTERS.map((letter) => ({
      id: `opt_${letter.toLowerCase()}`,
      letter,
      text: '',
      isCorrect: false,
    })),
    solution: '',
    taxonomy: {
      subjectId: '',
      chapterId: '',
      difficulty: 'medium',
    },
    author: 'Giảng viên',
    updatedAt: '',
    examUsageCount: 0,
  });

  const [loading, setLoading] = useState(true);
  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
  const [isDeleting, setIsDeleting] = useState(false);

  useEffect(() => {
    if (!questionId || !/^\d+$/.test(String(questionId))) {
      setLoading(false);
      return;
    }

    let active = true;
    setLoading(true);
    questionService
      .getQuestionDetail(questionId)
      .then((res) => {
        if (!active) return;
        const q = res?.data;
        if (!q) return;

        const answers = Array.isArray(q.answers)
          ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
          : [];

        const subjectLabel = q.subject
          ? q.subject.code
            ? `${q.subject.code} - ${q.subject.name}`
            : q.subject.name
          : 'Chưa phân môn';

        setQuestion({
          id: q.id,
          code: `Q-${String(q.id).padStart(4, '0')}`,
          subjectId: q.subject_id,
          subjectLabel,
          chapterLabel: q.chapter?.name || 'Không phân chương',
          stem: q.content || '',
          imageUrl: q.image_url || null,
          imageName: q.image ? q.image.split('/').pop() : '',
          options: answers.slice(0, 4).map((ans, idx) => ({
            id: ans.id || idx,
            letter: LETTERS[idx] || String(idx + 1),
            text: ans.content || '',
            isCorrect: Boolean(ans.is_correct),
          })),
          solution: q.explanation || '',
          taxonomy: {
            subjectId: q.subject_id ? String(q.subject_id) : '',
            chapterId: q.chapter_id ? String(q.chapter_id) : '',
            difficulty: q.difficulty || 'medium',
          },
          author: q.creator?.name || 'Giảng viên',
          updatedAt: q.updated_at ? new Date(q.updated_at).toLocaleDateString('vi-VN') : '',
          examUsageCount: q.exam_questions_count ?? 0,
        });
      })
      .catch((error) => {
        if (active) {
          alert(getApiErrorMessage(error, 'Không thể tải chi tiết câu hỏi.'));
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [questionId]);

  const handleBack = () => {
    navigate(-1);
  };

  const handleEditClick = () => {
    navigate(`${portalPrefix}/questions/edit/${question.id || questionId}`);
  };

  const handleConfirmDelete = async () => {
    setIsDeleting(true);
    try {
      await questionService.deleteQuestion(question.id || questionId);
      setIsDeleteModalOpen(false);
      alert(`Đã xóa câu hỏi ${question.code} thành công.`);
      navigate(
        question.subjectId ? `${portalPrefix}/questions/${question.subjectId}/list` : `${portalPrefix}/questions`
      );
    } catch (error) {
      setIsDeleteModalOpen(false);
      alert(getApiErrorMessage(error, 'Không thể xóa câu hỏi này.'));
    } finally {
      setIsDeleting(false);
    }
  };

  return (
    <div className="qc-create-page">
      {/* 1. Top Navigation & Action Bar */}
      <CreateHeaderActionBar
        title={`Chi tiết câu hỏi ${question.code}`}
        onBack={handleBack}
        rightActions={
          <>
            <button
              type="button"
              className="qc-btn qc-btn--cancel"
              onClick={() => setIsDeleteModalOpen(true)}
              disabled={loading}
              style={{ color: '#DC2626', borderColor: '#FECACA', background: '#FEF2F2' }}
            >
              <span className="qc-btn-icon">
                <IconTrash width={13} height={14} color="#DC2626" />
              </span>
              <span>Xóa câu hỏi</span>
            </button>

            <button
              type="button"
              className="qc-btn qc-btn--primary"
              onClick={handleEditClick}
              disabled={loading}
            >
              <span className="qc-btn-icon">
                <IconEdit width={13} height={13} color="#FFFFFF" />
              </span>
              <span>Chỉnh sửa</span>
            </button>
          </>
        }
      />

      {/* 2. Main Canvas Grid (2 Columns - giống hệt Thêm câu hỏi) */}
      <main className="qc-main-canvas">
        <section className="qc-left-column">
          <CreateStemEditor
            stem={question.stem}
            imageUrl={question.imageUrl}
            imageName={question.imageName}
            readOnly
          />

          <CreateAnswerOptions options={question.options} readOnly />

          <CreateSolutionEditor solution={question.solution} readOnly />
        </section>

        <aside className="qc-right-column">
          <CreateTaxonomyPanel
            taxonomy={question.taxonomy}
            readOnly
            readOnlyLabels={{
              subject: loading ? 'Đang tải...' : question.subjectLabel,
              chapter: loading ? 'Đang tải...' : question.chapterLabel,
            }}
          />
        </aside>
      </main>

      {/* Popup xác nhận xóa câu hỏi */}
      <QuestionDeleteModal
        isOpen={isDeleteModalOpen}
        question={{ ...question, title: question.stem }}
        onConfirm={handleConfirmDelete}
        onCancel={() => setIsDeleteModalOpen(false)}
        isDeleting={isDeleting}
      />
    </div>
  );
}
