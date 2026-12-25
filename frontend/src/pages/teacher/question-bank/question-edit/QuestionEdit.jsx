import React, { useState, useEffect } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import CreateHeaderActionBar from '../question-create/CreateHeaderActionBar';
import CreateStemEditor from '../question-create/CreateStemEditor';
import CreateAnswerOptions from '../question-create/CreateAnswerOptions';
import CreateSolutionEditor from '../question-create/CreateSolutionEditor';
import CreateTaxonomyPanel from '../question-create/CreateTaxonomyPanel';
import { INITIAL_CREATE_QUESTION } from '../question-create/questionCreateData';
import { questionService } from '../../../../services/questionService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import '../question-create/question-create.css';

const LETTERS = ['A', 'B', 'C', 'D'];

const formatFileSize = (bytes) => {
  if (!bytes || Number.isNaN(Number(bytes))) return '';
  const size = Number(bytes);
  if (size < 1024) return `${size} B`;
  if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
  return `${(size / (1024 * 1024)).toFixed(2)} MB`;
};

/**
 * QuestionEdit - Màn hình Chỉnh sửa câu hỏi (dùng chung giao diện chuẩn với Thêm câu hỏi)
 */
export default function QuestionEdit() {
  const { questionId } = useParams();
  const navigate = useNavigate();
  const portalPrefix = usePortalPrefix();

  const [question, setQuestion] = useState({
    ...INITIAL_CREATE_QUESTION,
    id: questionId || '',
    code: questionId ? `Q-${String(questionId).padStart(4, '0')}` : '',
  });

  const [subjects, setSubjects] = useState([]);
  const [chapters, setChapters] = useState([]);
  const [loadingQuestion, setLoadingQuestion] = useState(true);
  const [loadingSubjects, setLoadingSubjects] = useState(true);
  const [loadingChapters, setLoadingChapters] = useState(false);
  const [isUploadingImage, setIsUploadingImage] = useState(false);
  const [isSaving, setIsSaving] = useState(false);

  // Truy vấn danh sách môn học thật từ API
  useEffect(() => {
    let active = true;
    setLoadingSubjects(true);
    subjectService
      .getSubjects({ per_page: 100 })
      .then((res) => {
        if (active) {
          setSubjects(Array.isArray(res?.data) ? res.data : []);
        }
      })
      .catch(() => {
        if (active) setSubjects([]);
      })
      .finally(() => {
        if (active) setLoadingSubjects(false);
      });

    return () => {
      active = false;
    };
  }, []);

  // Truy vấn chi tiết câu hỏi cần chỉnh sửa từ API
  useEffect(() => {
    if (!questionId || !/^\d+$/.test(String(questionId))) {
      setLoadingQuestion(false);
      return;
    }

    let active = true;
    setLoadingQuestion(true);
    questionService
      .getQuestionDetail(questionId)
      .then((res) => {
        if (!active) return;
        const q = res?.data;
        if (!q) return;

        const answers = Array.isArray(q.answers)
          ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
          : [];

        const normalizedOptions = LETTERS.map((letter, idx) => {
          const ans = answers[idx];
          return {
            id: ans?.id || `opt_${letter.toLowerCase()}`,
            letter,
            text: ans?.content || '',
            isCorrect: Boolean(ans?.is_correct),
          };
        });

        setQuestion({
          id: q.id,
          code: `Q-${String(q.id).padStart(4, '0')}`,
          stem: q.content || '',
          image: q.image || null,
          imageUrl: q.image_url || null,
          imageName: q.image ? q.image.split('/').pop() : '',
          imageSize: '',
          options: normalizedOptions,
          solution: q.explanation || '',
          taxonomy: {
            subjectId: q.subject_id ? String(q.subject_id) : '',
            chapterId: q.chapter_id ? String(q.chapter_id) : '',
            difficulty: q.difficulty || 'medium',
          },
        });
      })
      .catch((error) => {
        if (active) {
          alert(getApiErrorMessage(error, 'Không thể tải thông tin câu hỏi.'));
        }
      })
      .finally(() => {
        if (active) setLoadingQuestion(false);
      });

    return () => {
      active = false;
    };
  }, [questionId]);

  // Truy vấn danh sách chương theo Môn học đang chọn
  useEffect(() => {
    const selectedSubjectId = question.taxonomy.subjectId;
    if (!selectedSubjectId) {
      setChapters([]);
      return;
    }

    let active = true;
    setLoadingChapters(true);
    subjectService
      .getChapters(selectedSubjectId)
      .then((res) => {
        if (!active) return;
        const list = Array.isArray(res?.data) ? res.data : [];
        setChapters(list);

        setQuestion((prev) => {
          const currentChapter = prev.taxonomy.chapterId;
          const chapterValid =
            currentChapter && list.some((ch) => String(ch.id) === String(currentChapter));

          if (currentChapter && !chapterValid) {
            return {
              ...prev,
              taxonomy: {
                ...prev.taxonomy,
                chapterId: '',
              },
            };
          }

          return prev;
        });
      })
      .catch(() => {
        if (active) setChapters([]);
      })
      .finally(() => {
        if (active) setLoadingChapters(false);
      });

    return () => {
      active = false;
    };
  }, [question.taxonomy.subjectId]);

  // 1. Đề bài & Ảnh minh họa
  const handleChangeStem = (stemText) => {
    setQuestion((prev) => ({ ...prev, stem: stemText }));
  };

  const handleUploadImage = async (file) => {
    setIsUploadingImage(true);
    try {
      const res = await questionService.uploadImage(file);
      const uploaded = res?.data;
      if (!uploaded?.path) {
        alert('Không nhận được đường dẫn ảnh từ máy chủ.');
        return;
      }
      setQuestion((prev) => ({
        ...prev,
        image: uploaded.path,
        imageUrl: uploaded.url,
        imageName: uploaded.original_name || file.name,
        imageSize: formatFileSize(uploaded.size || file.size),
      }));
    } catch (error) {
      alert(getApiErrorMessage(error, 'Không thể tải ảnh lên máy chủ.'));
    } finally {
      setIsUploadingImage(false);
    }
  };

  const handleRemoveImage = () => {
    if (window.confirm('Bạn có chắc muốn xóa ảnh minh họa này?')) {
      setQuestion((prev) => ({
        ...prev,
        image: null,
        imageUrl: null,
        imageName: '',
        imageSize: '',
      }));
    }
  };

  // 2. Các phương án A, B, C, D
  const handleSelectCorrect = (optId) => {
    setQuestion((prev) => ({
      ...prev,
      options: prev.options.map((opt) => ({
        ...opt,
        isCorrect: opt.id === optId,
      })),
    }));
  };

  const handleChangeOptionText = (optId, text) => {
    setQuestion((prev) => ({
      ...prev,
      options: prev.options.map((opt) =>
        opt.id === optId ? { ...opt, text } : opt
      ),
    }));
  };

  // 3. Lời giải chi tiết
  const handleChangeSolution = (solutionText) => {
    setQuestion((prev) => ({ ...prev, solution: solutionText }));
  };

  // 4. Phân loại học thuật (Môn học / Chương / Mức độ)
  const handleSelectSubject = (newSubjectId) => {
    setQuestion((prev) => ({
      ...prev,
      taxonomy: {
        ...prev.taxonomy,
        subjectId: newSubjectId,
        chapterId: '',
      },
    }));
  };

  const handleSelectChapter = (newChapterId) => {
    setQuestion((prev) => ({
      ...prev,
      taxonomy: {
        ...prev.taxonomy,
        chapterId: newChapterId,
      },
    }));
  };

  const handleSelectDifficulty = (newDifficulty) => {
    setQuestion((prev) => ({
      ...prev,
      taxonomy: {
        ...prev.taxonomy,
        difficulty: newDifficulty,
      },
    }));
  };

  // Validate trước khi lưu
  const validateQuestion = () => {
    if (!question.taxonomy.subjectId) {
      alert('Vui lòng chọn môn học để lưu câu hỏi.');
      return false;
    }
    if (!question.stem.trim()) {
      alert('Vui lòng nhập nội dung đề bài câu hỏi.');
      return false;
    }
    const emptyOption = question.options.find((opt) => !opt.text.trim());
    if (emptyOption) {
      alert(`Vui lòng nhập nội dung cho phương án ${emptyOption.letter}.`);
      return false;
    }
    const correctCount = question.options.filter((opt) => opt.isCorrect).length;
    if (correctCount !== 1) {
      alert('Vui lòng chọn đúng 1 đáp án đúng.');
      return false;
    }
    return true;
  };

  const handleBack = () => {
    navigate(-1);
  };

  const handleCancel = () => {
    if (window.confirm('Bạn có chắc muốn hủy các thay đổi chưa lưu?')) {
      navigate(`${portalPrefix}/questions/detail/${question.id || questionId}`);
    }
  };

  const handlePreview = () => {
    const correctOpt = question.options.find((o) => o.isCorrect);
    const subjectObj = subjects.find((s) => String(s.id) === String(question.taxonomy.subjectId));
    const chapterObj = chapters.find((c) => String(c.id) === String(question.taxonomy.chapterId));
    alert(
      `XEM TRƯỚC CÂU HỎI ${question.code}:\n\nMôn học: ${subjectObj?.name || '(Chưa chọn)'}\nChương: ${chapterObj?.name || 'Không phân chương'}\n\nĐề bài: ${question.stem || '(Trống)'}\n\nCác đáp án:\n${question.options
        .map((o) => `${o.letter}. ${o.text || '(Chưa nhập)'} ${o.isCorrect ? '★ (ĐÚNG)' : ''}`)
        .join('\n')}\n\nĐáp án đúng: ${correctOpt ? correctOpt.letter : 'Chưa chọn'}`
    );
  };

  const handleSave = async () => {
    if (!validateQuestion()) return;

    setIsSaving(true);
    try {
      await questionService.updateQuestion(question.id || questionId, {
        subject_id: Number(question.taxonomy.subjectId),
        chapter_id: question.taxonomy.chapterId ? Number(question.taxonomy.chapterId) : null,
        content: question.stem.trim(),
        difficulty: question.taxonomy.difficulty || 'medium',
        image: question.image || null,
        remove_image: !question.image,
        explanation: question.solution?.trim() || null,
        answers: question.options.slice(0, 4).map((opt, idx) => ({
          content: opt.text.trim(),
          is_correct: Boolean(opt.isCorrect),
          order: idx + 1,
        })),
      });
      alert(`Đã lưu thành công các thay đổi cho câu hỏi ${question.code}!`);
      navigate(`${portalPrefix}/questions/detail/${question.id || questionId}`);
    } catch (error) {
      alert(getApiErrorMessage(error, 'Không thể lưu thay đổi câu hỏi.'));
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className="qc-create-page">
      {/* 1. Top Navigation & Action Bar */}
      <CreateHeaderActionBar
        title={`Chỉnh sửa câu hỏi ${question.code}`}
        saveLabel="Lưu thay đổi"
        showSaveAndAddAnother={false}
        onBack={handleBack}
        onCancel={handleCancel}
        onPreview={handlePreview}
        onSave={handleSave}
        isSaving={isSaving || loadingQuestion}
      />

      {/* 2. Main Canvas Grid (2 Columns - giống hệt Thêm câu hỏi) */}
      <main className="qc-main-canvas">
        <section className="qc-left-column">
          <CreateStemEditor
            stem={question.stem}
            onChangeStem={handleChangeStem}
            imageUrl={question.imageUrl}
            imageName={question.imageName}
            imageSize={question.imageSize}
            isUploadingImage={isUploadingImage}
            onUploadImage={handleUploadImage}
            onRemoveImage={handleRemoveImage}
          />

          <CreateAnswerOptions
            options={question.options}
            onSelectCorrect={handleSelectCorrect}
            onChangeOptionText={handleChangeOptionText}
          />

          <CreateSolutionEditor
            solution={question.solution}
            onChangeSolution={handleChangeSolution}
          />
        </section>

        <aside className="qc-right-column">
          <CreateTaxonomyPanel
            taxonomy={question.taxonomy}
            subjects={subjects}
            chapters={chapters}
            loadingSubjects={loadingSubjects}
            loadingChapters={loadingChapters}
            onSelectSubject={handleSelectSubject}
            onSelectChapter={handleSelectChapter}
            onSelectDifficulty={handleSelectDifficulty}
          />
        </aside>
      </main>
    </div>
  );
}
