import React, { useState, useEffect } from 'react';
import { useNavigate, useParams, useLocation } from 'react-router-dom';
import CreateHeaderActionBar from './CreateHeaderActionBar';
import CreateStemEditor from './CreateStemEditor';
import CreateAnswerOptions from './CreateAnswerOptions';
import CreateSolutionEditor from './CreateSolutionEditor';
import CreateTaxonomyPanel from './CreateTaxonomyPanel';
import { INITIAL_CREATE_QUESTION } from './questionCreateData';
import { questionService } from '../../../../services/questionService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './question-create.css';

const OPTION_LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

const formatFileSize = (bytes) => {
  if (!bytes || Number.isNaN(Number(bytes))) return '';
  const size = Number(bytes);
  if (size < 1024) return `${size} B`;
  if (size < 1024 * 1024) return `${Math.round(size / 1024)} KB`;
  return `${(size / (1024 * 1024)).toFixed(2)} MB`;
};

/**
 * QuestionCreate - Màn hình Thêm câu hỏi mới (EduQuiz Studio)
 * - Cột trái: Đề bài, 4 phương án A-D, Hướng dẫn giải chi tiết
 * - Cột phải: Phân loại học thuật (Môn học, Chương, Mức độ) nối trực tiếp CSDL
 *   và cho phép đổi Môn/Chương để lưu vào nơi mong muốn.
 */
export default function QuestionCreate() {
  const navigate = useNavigate();
  const { subjectId } = useParams();
  const location = useLocation();

  const initialSubjectId =
    subjectId && /^\d+$/.test(String(subjectId)) ? String(subjectId) : '';
  const initialChapterId =
    location.state?.chapterId && /^\d+$/.test(String(location.state.chapterId))
      ? String(location.state.chapterId)
      : '';

  const [question, setQuestion] = useState({
    ...INITIAL_CREATE_QUESTION,
    taxonomy: {
      ...INITIAL_CREATE_QUESTION.taxonomy,
      subjectId: initialSubjectId,
      chapterId: initialChapterId,
    },
  });

  const [subjects, setSubjects] = useState([]);
  const [chapters, setChapters] = useState([]);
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
        if (!active) return;
        const list = Array.isArray(res?.data) ? res.data : [];
        setSubjects(list);

        if (!initialSubjectId && list.length > 0) {
          setQuestion((prev) => ({
            ...prev,
            taxonomy: {
              ...prev.taxonomy,
              subjectId: prev.taxonomy.subjectId || String(list[0].id),
            },
          }));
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
  }, [initialSubjectId]);

  // Truy vấn danh sách chương thật mỗi khi đổi Môn học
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

  // 1. Cập nhật đề bài & tải ảnh từ máy tính
  const handleChangeStem = (stemTextOrUpdater) => {
    setQuestion((prev) => ({
      ...prev,
      stem:
        typeof stemTextOrUpdater === 'function'
          ? stemTextOrUpdater(prev.stem)
          : stemTextOrUpdater,
    }));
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
    setQuestion((prev) => ({
      ...prev,
      image: null,
      imageUrl: null,
      imageName: '',
      imageSize: '',
    }));
  };

  // 2. Chọn đáp án đúng
  const handleSelectCorrect = (optId) => {
    setQuestion((prev) => ({
      ...prev,
      options: prev.options.map((opt) => ({
        ...opt,
        isCorrect: opt.id === optId,
      })),
    }));
  };

  // 3. Sửa nội dung phương án
  const handleChangeOptionText = (optId, text) => {
    setQuestion((prev) => ({
      ...prev,
      options: prev.options.map((opt) =>
        opt.id === optId ? { ...opt, text } : opt
      ),
    }));
  };

  // 4. Xóa phương án lựa chọn
  const handleDeleteOption = (optId) => {
    if (question.options.length <= 2) {
      alert('Câu hỏi trắc nghiệm cần tối thiểu 2 phương án lựa chọn.');
      return;
    }
    setQuestion((prev) => {
      const remaining = prev.options.filter((opt) => opt.id !== optId);
      const reindexed = remaining.map((opt, idx) => ({
        ...opt,
        letter: OPTION_LETTERS[idx] || String.fromCharCode(65 + idx),
      }));
      const hasCorrect = reindexed.some((opt) => opt.isCorrect);
      if (!hasCorrect && reindexed.length > 0) {
        reindexed[0].isCorrect = true;
      }
      return { ...prev, options: reindexed };
    });
  };

  // 5. Thêm phương án lựa chọn mới
  const handleAddOption = () => {
    if (question.options.length >= 8) {
      alert('Tối đa 8 phương án lựa chọn cho một câu hỏi.');
      return;
    }
    setQuestion((prev) => {
      const nextIndex = prev.options.length;
      const nextLetter = OPTION_LETTERS[nextIndex] || String.fromCharCode(65 + nextIndex);
      const newOption = {
        id: `opt_${Date.now()}_${nextIndex}`,
        letter: nextLetter,
        text: '',
        isCorrect: false,
      };
      return {
        ...prev,
        options: [...prev.options, newOption],
      };
    });
  };

  // 6. Cập nhật lời giải
  const handleChangeSolution = (solutionText) => {
    setQuestion((prev) => ({ ...prev, solution: solutionText }));
  };

  // 7. Chọn Môn học / Chương / Mức độ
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

  // Kiểm tra tính hợp lệ của câu hỏi (thuần chọn 1 trong 4 đáp án)
  const validateQuestion = () => {
    if (!question.taxonomy.subjectId) {
      alert('Vui lòng chọn môn học để lưu câu hỏi.');
      return false;
    }
    if (!question.stem.trim()) {
      alert('Vui lòng nhập nội dung đề bài câu hỏi.');
      return false;
    }
    if (question.options.length !== 4) {
      alert('Hệ thống chỉ hỗ trợ câu hỏi trắc nghiệm đúng 4 đáp án (A, B, C, D).');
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

  const buildPayload = () => ({
    subject_id: Number(question.taxonomy.subjectId),
    chapter_id: question.taxonomy.chapterId ? Number(question.taxonomy.chapterId) : null,
    content: question.stem.trim(),
    difficulty: question.taxonomy.difficulty || 'medium',
    image: question.image || null,
    explanation: question.solution?.trim() || null,
    status: 'active',
    answers: question.options.slice(0, 4).map((opt, idx) => ({
      content: opt.text.trim(),
      is_correct: Boolean(opt.isCorrect),
      order: idx + 1,
    })),
  });

  // Điều hướng quay lại
  const handleBack = () => {
    navigate(-1);
  };

  // Hủy bỏ
  const handleCancel = () => {
    if (question.stem || question.options.some((opt) => opt.text)) {
      if (window.confirm('Bạn có thay đổi chưa lưu. Bạn có chắc chắn muốn hủy không?')) {
        navigate(-1);
      }
    } else {
      navigate(-1);
    }
  };

  // Xem trước câu hỏi
  const handlePreview = () => {
    const correctOpt = question.options.find((o) => o.isCorrect);
    const subjectObj = subjects.find((s) => String(s.id) === String(question.taxonomy.subjectId));
    const chapterObj = chapters.find((c) => String(c.id) === String(question.taxonomy.chapterId));
    alert(
      `XEM TRƯỚC CÂU HỎI:\n\nMôn học: ${subjectObj?.name || '(Chưa chọn)'}\nChương: ${chapterObj?.name || 'Không phân chương'}\n\nĐề bài: ${question.stem || '(Trống)'}\n\nCác đáp án:\n${question.options
        .map((o) => `${o.letter}. ${o.text || '(Chưa nhập)'} ${o.isCorrect ? '★ (ĐÚNG)' : ''}`)
        .join('\n')}\n\nĐáp án đúng: ${correctOpt ? correctOpt.letter : 'Chưa chọn'}`
    );
  };

  // Lưu câu hỏi qua API thật
  const handleSave = async () => {
    if (!validateQuestion()) return;

    setIsSaving(true);
    try {
      await questionService.createQuestion(buildPayload());
      alert('Lưu câu hỏi mới thành công vào Ngân hàng câu hỏi!');
      navigate(-1);
    } catch (error) {
      alert(getApiErrorMessage(error, 'Không thể lưu câu hỏi mới.'));
    } finally {
      setIsSaving(false);
    }
  };

  // Lưu & Thêm câu khác qua API thật
  const handleSaveAndAddAnother = async () => {
    if (!validateQuestion()) return;

    setIsSaving(true);
    try {
      await questionService.createQuestion(buildPayload());
      alert('Đã lưu câu hỏi thành công! Form đã được làm mới để nhập câu tiếp theo.');
      setQuestion((prev) => ({
        ...INITIAL_CREATE_QUESTION,
        taxonomy: prev.taxonomy,
      }));
    } catch (error) {
      alert(getApiErrorMessage(error, 'Không thể lưu câu hỏi mới.'));
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <div className="qc-create-page">
      {/* 1. Top Navigation & Action Bar */}
      <CreateHeaderActionBar
        onBack={handleBack}
        onCancel={handleCancel}
        onPreview={handlePreview}
        onSaveAndAddAnother={handleSaveAndAddAnother}
        onSave={handleSave}
        isSaving={isSaving}
      />

      {/* 2. Main Canvas Grid (2 Columns) */}
      <main className="qc-main-canvas">
        {/* CỘT TRÁI (8 Cột / ~68%): Question Canvas */}
        <section className="qc-left-column">
          {/* Card 1: Question Stem Editor */}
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

          {/* Card 2: Question Options */}
          <CreateAnswerOptions
            options={question.options}
            onSelectCorrect={handleSelectCorrect}
            onChangeOptionText={handleChangeOptionText}
            onDeleteOption={handleDeleteOption}
            onAddOption={handleAddOption}
          />

          {/* Card 3: Detailed Solution Editor */}
          <CreateSolutionEditor
            solution={question.solution}
            onChangeSolution={handleChangeSolution}
          />
        </section>

        {/* CỘT PHẢI (4 Cột / ~32%): Taxonomy Panel */}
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
