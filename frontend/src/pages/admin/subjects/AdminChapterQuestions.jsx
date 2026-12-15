import { useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import QuestionCard from '../../teacher/question-bank/question-list/QuestionCard';
import { chapterService } from '../../../services/chapterService';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { questionService } from '../../../services/adminQuestionService';
import { subjectService } from '../../../services/adminSubjectService';
import '../../teacher/question-bank/question-list/question-list.css';
import './admin-chapter-questions.css';

const DIFFICULTY_LABELS = {
  easy: 'DỄ',
  medium: 'TRUNG BÌNH',
  hard: 'KHÓ',
};

function toQuestionCard(question, chapter) {
  const options = question.format === 'true-false'
    ? ['Đúng', 'Sai']
    : (question.options || []);

  return {
    ...question,
    code: `Q-${String(question.id).padStart(6, '0')}`,
    bloom: DIFFICULTY_LABELS[question.difficulty] || 'CHƯA PHÂN LOẠI',
    bloomType: question.difficulty === 'hard' ? 'vd-cao' : question.difficulty === 'medium' ? 'thong-hieu' : 'nhan-biet',
    chapter: chapter.title,
    type: question.format === 'short-answer' ? 'short-answer' : question.format === 'essay' ? 'essay' : 'mcq',
    content: question.stem,
    options: options.map((text, index) => ({
      key: String.fromCharCode(65 + index),
      text,
      isCorrect: text === question.answer,
    })),
    shortAnswer: question.answer || '',
    tags: [],
    usageCount: 0,
  };
}

export default function AdminChapterQuestions() {
  const { subjectId, chapterId } = useParams();
  const navigate = useNavigate();
  const [subject, setSubject] = useState(null);
  const [chapter, setChapter] = useState(null);
  const [questions, setQuestions] = useState([]);
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 10, total: 0 });
  const [search, setSearch] = useState('');
  const [page, setPage] = useState(1);
  const [refreshVersion, setRefreshVersion] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [pageError, setPageError] = useState('');
  const [toastMessage, setToastMessage] = useState('');
  const [viewingQuestion, setViewingQuestion] = useState(null);

  useEffect(() => {
    let isMounted = true;

    Promise.all([
      subjectService.getSubject(subjectId),
      chapterService.getChapter(subjectId, chapterId),
      questionService.getQuestions(chapterId, {
        page,
        per_page: 10,
        search: search.trim() || undefined,
      }),
    ])
      .then(([loadedSubject, loadedChapter, result]) => {
        if (isMounted) {
          setSubject(loadedSubject);
          setChapter(loadedChapter);
          setQuestions(result.questions);
          setMeta(result.meta);
          setPageError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setPageError(extractApiErrorMessage(error, 'Không thể tải câu hỏi của chương.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setIsLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, [subjectId, chapterId, page, search, refreshVersion]);

  const cardQuestions = useMemo(
    () => chapter ? questions.map((question) => toQuestionCard(question, chapter)) : [],
    [questions, chapter]
  );

  const showToast = (message) => {
    setToastMessage(message);
    window.setTimeout(() => setToastMessage(''), 3000);
  };

  const handleDeleteQuestion = async (question) => {
    if (!window.confirm('Bạn có chắc chắn muốn xóa câu hỏi này?')) {
      return;
    }

    try {
      await questionService.deleteQuestion(chapterId, question.id);
      if (questions.length === 1 && page > 1) {
        setPage((currentPage) => currentPage - 1);
      }
      setRefreshVersion((version) => version + 1);
      showToast('Đã xóa câu hỏi.');
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể xóa câu hỏi.'));
    }
  };

  if (isLoading) {
    return <div className="ql-page-container">Đang tải câu hỏi...</div>;
  }

  if (pageError || !subject || !chapter) {
    return (
      <div className="ql-page-container aq-admin-question-list">
        <p className="aq-error">{pageError || 'Không tìm thấy chương.'}</p>
        <Link to={`/admin/subjects/${subjectId}`}>Quay lại môn học</Link>
      </div>
    );
  }

  return (
    <div className="ql-page-container aq-admin-question-list">
      {toastMessage && <div className="aq-toast">{toastMessage}</div>}

      <header className="aq-header">
        <div>
          <div className="aq-breadcrumb">
            <Link to="/admin/subjects">Ngân hàng câu hỏi</Link>
            <span>/</span>
            <Link to={`/admin/subjects/${subject.id}`}>{subject.name}</Link>
            <span>/</span>
            <span>{chapter.title}</span>
          </div>
          <h1 className="ql-page-title">{chapter.title}</h1>
          <p className="ql-page-desc">{subject.code} · {subject.name} · {meta.total} câu hỏi</p>
        </div>
        <button
          type="button"
          className="ql-btn aq-primary"
          onClick={() => navigate(`/admin/subjects/${subjectId}/chapters/${chapterId}/questions/create`)}
        >
          + Thêm câu hỏi
        </button>
      </header>

      <div className="aq-search">
        <input
          type="search"
          value={search}
          placeholder="Tìm trong nội dung câu hỏi..."
          onChange={(event) => {
            setSearch(event.target.value);
            setPage(1);
          }}
        />
      </div>

      {pageError && <p className="aq-error">{pageError}</p>}

      <div className="ql-canvas">
        {cardQuestions.length > 0 ? cardQuestions.map((cardQuestion, index) => (
          <QuestionCard
            key={cardQuestion.id}
            question={cardQuestion}
            isSelected={false}
            onToggleSelect={() => {}}
            onViewDetail={() => setViewingQuestion(questions[index])}
            onEdit={() => navigate(`/admin/subjects/${subjectId}/chapters/${chapterId}/questions/${questions[index].id}/edit`)}
            onDelete={() => handleDeleteQuestion(questions[index])}
          />
        )) : (
          <div className="ql-empty-state">
            <h3 className="ql-empty-title">{search ? 'Không tìm thấy câu hỏi' : 'Chương chưa có câu hỏi'}</h3>
            <p className="ql-empty-desc">Thêm câu hỏi để xây dựng ngân hàng cho chương này.</p>
          </div>
        )}
      </div>

      <footer className="aq-pagination">
        <span>
          {meta.total === 0 ? 0 : (page - 1) * meta.per_page + 1}–{Math.min(page * meta.per_page, meta.total)} / {meta.total}
        </span>
        <div>
          <button type="button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>Trước</button>
          <span>Trang {page} / {Math.max(1, meta.last_page)}</span>
          <button type="button" disabled={page >= meta.last_page} onClick={() => setPage((value) => value + 1)}>Sau</button>
        </div>
      </footer>

      {viewingQuestion && (
        <div className="aq-modal-backdrop" onClick={() => setViewingQuestion(null)}>
          <section className="aq-modal" onClick={(event) => event.stopPropagation()}>
            <h2>Chi tiết câu hỏi Q-{String(viewingQuestion.id).padStart(6, '0')}</h2>
            <p className="aq-question-stem">{viewingQuestion.stem}</p>
            {(viewingQuestion.options || []).map((option, index) => (
              <div className={`aq-answer-option ${option === viewingQuestion.answer ? 'is-correct' : ''}`} key={`${option}-${index}`}>
                {String.fromCharCode(65 + index)}. {option}
              </div>
            ))}
            {viewingQuestion.answer && <p><strong>Đáp án:</strong> {viewingQuestion.answer}</p>}
            {viewingQuestion.explanation && <p><strong>Lời giải:</strong><br />{viewingQuestion.explanation}</p>}
            <div className="aq-modal-actions">
              <button type="button" onClick={() => setViewingQuestion(null)}>Đóng</button>
              <button type="button" className="aq-primary" onClick={() => {
                navigate(`/admin/subjects/${subjectId}/chapters/${chapterId}/questions/${viewingQuestion.id}/edit`);
                setViewingQuestion(null);
              }}>Sửa câu hỏi</button>
            </div>
          </section>
        </div>
      )}

    </div>
  );
}
