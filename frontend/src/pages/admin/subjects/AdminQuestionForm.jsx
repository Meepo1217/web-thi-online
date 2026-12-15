import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { chapterService } from '../../../services/chapterService';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { questionService } from '../../../services/adminQuestionService';
import { subjectService } from '../../../services/adminSubjectService';
import './admin-question-form.css';

const EMPTY_QUESTION = {
  format: 'single-choice',
  stem: '',
  options: ['', ''],
  answer: '',
  explanation: '',
  difficulty: 'medium',
};

const OPTION_LABELS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];

export default function AdminQuestionForm() {
  const { subjectId, chapterId, questionId } = useParams();
  const navigate = useNavigate();
  const isEditing = Boolean(questionId);
  const listPath = `/admin/subjects/${subjectId}/chapters/${chapterId}/questions`;
  const [subject, setSubject] = useState(null);
  const [chapter, setChapter] = useState(null);
  const [question, setQuestion] = useState(EMPTY_QUESTION);
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [pageError, setPageError] = useState('');
  const [formError, setFormError] = useState('');

  useEffect(() => {
    let isMounted = true;
    const requests = [
      subjectService.getSubject(subjectId),
      chapterService.getChapter(subjectId, chapterId),
    ];

    if (isEditing) {
      requests.push(questionService.getQuestion(chapterId, questionId));
    }

    Promise.all(requests)
      .then(([loadedSubject, loadedChapter, loadedQuestion]) => {
        if (!isMounted) {
          return;
        }

        setSubject(loadedSubject);
        setChapter(loadedChapter);

        if (loadedQuestion) {
          setQuestion({
            format: loadedQuestion.format,
            stem: loadedQuestion.stem,
            options: loadedQuestion.options?.length ? loadedQuestion.options : ['', ''],
            answer: loadedQuestion.answer || '',
            explanation: loadedQuestion.explanation || '',
            difficulty: loadedQuestion.difficulty || 'medium',
          });
        }
      })
      .catch((error) => {
        if (isMounted) {
          setPageError(extractApiErrorMessage(error, 'Không thể tải thông tin câu hỏi.'));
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
  }, [subjectId, chapterId, questionId, isEditing]);

  const updateQuestion = (field, value) => {
    setQuestion((previous) => ({ ...previous, [field]: value }));
  };

  const changeFormat = (format) => {
    setQuestion((previous) => ({
      ...previous,
      format,
      options: format === 'single-choice' ? (previous.options.length >= 2 ? previous.options : ['', '']) : [],
      answer: '',
    }));
  };

  const changeOption = (index, value) => {
    setQuestion((previous) => {
      const options = previous.options.map((option, optionIndex) => (
        optionIndex === index ? value : option
      ));

      return {
        ...previous,
        options,
        answer: previous.options[index] === previous.answer ? value : previous.answer,
      };
    });
  };

  const addOption = () => {
    setQuestion((previous) => (
      previous.options.length >= OPTION_LABELS.length
        ? previous
        : { ...previous, options: [...previous.options, ''] }
    ));
  };

  const removeOption = (index) => {
    setQuestion((previous) => {
      if (previous.options.length <= 2) {
        return previous;
      }

      const removedOption = previous.options[index];
      const options = previous.options.filter((_, optionIndex) => optionIndex !== index);

      return {
        ...previous,
        options,
        answer: removedOption === previous.answer ? '' : previous.answer,
      };
    });
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setFormError('');

    const options = question.format === 'single-choice'
      ? question.options.map((option) => option.trim())
      : [];

    if (question.format === 'single-choice') {
      if (options.length < 2 || options.some((option) => !option)) {
        setFormError('Vui lòng nhập ít nhất 2 phương án trả lời.');
        return;
      }

      if (!options.includes(question.answer.trim())) {
        setFormError('Vui lòng chọn một phương án làm đáp án đúng.');
        return;
      }
    }

    if (question.format === 'true-false' && !['Đúng', 'Sai'].includes(question.answer)) {
      setFormError('Vui lòng chọn đáp án đúng hoặc sai.');
      return;
    }

    setIsSaving(true);
    try {
      const payload = {
        format: question.format,
        stem: question.stem.trim(),
        options,
        answer: question.answer.trim(),
        explanation: question.explanation.trim(),
        difficulty: question.difficulty,
      };

      if (isEditing) {
        await questionService.updateQuestion(chapterId, questionId, payload);
      } else {
        await questionService.createQuestion(chapterId, payload);
      }

      navigate(listPath, { replace: true });
    } catch (error) {
      setFormError(extractApiErrorMessage(error, 'Không thể lưu câu hỏi.'));
    } finally {
      setIsSaving(false);
    }
  };

  if (isLoading) {
    return <div className="aq-question-form-page">Đang tải biểu mẫu...</div>;
  }

  if (pageError || !subject || !chapter) {
    return (
      <div className="aq-question-form-page">
        <p className="aq-form-error">{pageError || 'Không tìm thấy chương.'}</p>
        <Link to={listPath}>Quay lại danh sách câu hỏi</Link>
      </div>
    );
  }

  return (
    <div className="aq-question-form-page">
      <header className="aq-form-header">
        <div className="aq-form-heading">
          <Link className="aq-form-back" to={listPath}>← Quay lại danh sách</Link>
          <h1>{isEditing ? 'Chỉnh sửa câu hỏi' : 'Thêm câu hỏi mới'}</h1>
          <p>{subject.name} · {chapter.title}</p>
        </div>
        <div className="aq-form-header-actions">
          <button type="button" className="aq-form-button aq-form-button-secondary" onClick={() => navigate(listPath)}>
            Hủy
          </button>
          <button type="submit" form="aq-question-form" className="aq-form-button aq-form-button-primary" disabled={isSaving}>
            {isSaving ? 'Đang lưu...' : 'Lưu câu hỏi'}
          </button>
        </div>
      </header>

      <form id="aq-question-form" className="aq-question-form-grid" onSubmit={handleSubmit}>
        <main className="aq-form-main-column">
          <section className="aq-form-panel">
            <div className="aq-form-panel-heading">
              <span className="aq-form-step">1</span>
              <div>
                <h2>Nội dung câu hỏi</h2>
                <p>Nhập đầy đủ nội dung câu hỏi.</p>
              </div>
            </div>
            <textarea
              className="aq-form-stem"
              value={question.stem}
              onChange={(event) => updateQuestion('stem', event.target.value)}
              placeholder="Nhập nội dung câu hỏi..."
              maxLength={20000}
              rows={7}
              required
            />
            <span className="aq-form-character-count">{question.stem.length} / 20.000 ký tự</span>
          </section>

          <section className="aq-form-panel">
            <div className="aq-form-panel-heading">
              <span className="aq-form-step">2</span>
              <div>
                <h2>Phương án trả lời</h2>
                <p>Chọn đáp án đúng bằng nút tròn bên cạnh.</p>
              </div>
            </div>

            {question.format === 'single-choice' && (
              <>
                <div className="aq-form-options">
                  {question.options.map((option, index) => (
                    <div className="aq-form-option" key={`option-${index}`}>
                      <input
                        type="radio"
                        name="correct-answer"
                        aria-label={`Chọn phương án ${OPTION_LABELS[index]} là đáp án đúng`}
                        checked={question.answer === option && Boolean(option)}
                        onChange={() => updateQuestion('answer', option)}
                      />
                      <span className="aq-form-option-letter">{OPTION_LABELS[index]}</span>
                      <input
                        type="text"
                        value={option}
                        onChange={(event) => changeOption(index, event.target.value)}
                        placeholder={`Nội dung phương án ${OPTION_LABELS[index]}`}
                        maxLength={2000}
                        required
                      />
                      <button
                        type="button"
                        className="aq-form-option-remove"
                        onClick={() => removeOption(index)}
                        disabled={question.options.length <= 2}
                        aria-label={`Xóa phương án ${OPTION_LABELS[index]}`}
                      >
                        ×
                      </button>
                    </div>
                  ))}
                </div>
                <button type="button" className="aq-form-add-option" onClick={addOption} disabled={question.options.length >= OPTION_LABELS.length}>
                  + Thêm phương án
                </button>
              </>
            )}

            {question.format === 'true-false' && (
              <div className="aq-form-true-false">
                {['Đúng', 'Sai'].map((answer) => (
                  <label className={question.answer === answer ? 'is-selected' : ''} key={answer}>
                    <input
                      type="radio"
                      name="true-false-answer"
                      value={answer}
                      checked={question.answer === answer}
                      onChange={() => updateQuestion('answer', answer)}
                    />
                    {answer}
                  </label>
                ))}
              </div>
            )}

            {(question.format === 'short-answer' || question.format === 'essay') && (
              <label className="aq-form-field">
                <span>Đáp án tham khảo</span>
                <textarea
                  value={question.answer}
                  onChange={(event) => updateQuestion('answer', event.target.value)}
                  rows={3}
                />
              </label>
            )}
          </section>

          <section className="aq-form-panel">
            <div className="aq-form-panel-heading">
              <span className="aq-form-step aq-form-step-muted">3</span>
              <div>
                <h2>Lời giải</h2>
                <p>Phần này không bắt buộc.</p>
              </div>
            </div>
            <textarea
              className="aq-form-explanation"
              value={question.explanation}
              onChange={(event) => updateQuestion('explanation', event.target.value)}
              placeholder="Nhập lời giải hoặc giải thích đáp án..."
              rows={5}
            />
          </section>
        </main>

        <aside className="aq-form-sidebar">
          <section className="aq-form-panel">
            <h2>Định dạng câu hỏi</h2>
            <label className="aq-form-field">
              <span>Loại câu hỏi</span>
              <select value={question.format} onChange={(event) => changeFormat(event.target.value)}>
                <option value="single-choice">Trắc nghiệm</option>
                <option value="true-false">Đúng / Sai</option>
                <option value="short-answer">Trả lời ngắn</option>
                <option value="essay">Tự luận</option>
              </select>
            </label>
          </section>

          <section className="aq-form-panel">
            <h2>Phân loại câu hỏi</h2>
            <label className="aq-form-field">
              <span>Độ khó</span>
              <select value={question.difficulty} onChange={(event) => updateQuestion('difficulty', event.target.value)}>
                <option value="easy">Dễ</option>
                <option value="medium">Trung bình</option>
                <option value="hard">Khó</option>
              </select>
            </label>
          </section>

          {formError && <p className="aq-form-error" role="alert">{formError}</p>}
        </aside>
      </form>

      <div className="aq-form-mobile-actions">
        <button type="button" className="aq-form-button aq-form-button-secondary" onClick={() => navigate(listPath)}>
          Hủy
        </button>
        <button type="submit" form="aq-question-form" className="aq-form-button aq-form-button-primary" disabled={isSaving}>
          {isSaving ? 'Đang lưu...' : 'Lưu câu hỏi'}
        </button>
      </div>
    </div>
  );
}
