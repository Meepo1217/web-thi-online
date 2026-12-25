import React, { useState, useMemo, useEffect, useCallback } from 'react';
import { useParams, useNavigate, useLocation } from 'react-router-dom';
import ExamEditHeaderBar from './ExamEditHeaderBar';
import ExamEditMetadataCard from './ExamEditMetadataCard';
import ExamEditQuestionEditor from './ExamEditQuestionEditor';
import ExamEditQuestionList from './ExamEditQuestionList';
import ExamEditMatrixSidebar from './ExamEditMatrixSidebar';
import ExamEditBottomBar from './ExamEditBottomBar';
import SelectQuestionsModal from './SelectQuestionsModal';
import ImportExamFileModal from './ImportExamFileModal';
import ExportExamModal from './ExportExamModal';
import { IconFileText, IconEdit } from '../../../../components/ui/icons';
import { examService } from '../../../../services/examService';
import { questionService } from '../../../../services/questionService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import { usePortalPrefix } from '../../../../utils/portalPath';
import './exam-edit.css';

const OPTION_KEYS = ['A', 'B', 'C', 'D'];
const DIFF_LABELS = {
  easy: 'Dễ (Nhận biết)',
  medium: 'Trung bình (Thông hiểu)',
  hard: 'Khó (Vận dụng)',
};

function mapApiQuestionToEditItem(q, idx) {
  const answers = Array.isArray(q.answers)
    ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
    : [];

  const options = OPTION_KEYS.map((letter, i) => {
    const ans = answers[i];
    return {
      id: letter,
      answerId: ans?.id || null,
      text: ans?.content || '',
      isCorrect: Boolean(ans?.is_correct),
    };
  });

  const correctOption = options.find((o) => o.isCorrect)?.id || 'A';
  const scoreVal = Number(q.exam_score ?? 1);

  return {
    id: q.id,
    questionId: q.id,
    number: idx + 1,
    score: scoreVal,
    difficulty: q.difficulty || 'medium',
    type: 'Trắc nghiệm 4 đáp án',
    points: `${scoreVal.toFixed(2)} Điểm`,
    bloom: DIFF_LABELS[q.difficulty] || 'Trung bình (Thông hiểu)',
    stem: q.content || '',
    correctOption,
    isCompleted: Boolean(q.content),
    isDirty: false,
    options,
  };
}

/**
 * ExamEdit - Màn hình Chỉnh sửa đề thi nối 100% API thật
 * - GET /api/v1/teacher/exams/{id}
 * - PUT /api/v1/teacher/exams/{id}
 * - PUT /api/v1/teacher/exams/{id}/questions
 * - PATCH /api/v1/teacher/exams/{id}/status
 */
export default function ExamEdit() {
  const { subjectId, examId } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const portalPrefix = usePortalPrefix();

  const passedExam = location.state?.exam;

  const [examInfo, setExamInfo] = useState({
    id: examId || passedExam?.id || '',
    code: passedExam?.code || '',
    subjectId: subjectId && /^\d+$/.test(String(subjectId)) ? Number(subjectId) : (passedExam?.subject_id || null),
    subject: passedExam?.subject?.name || '',
    title: passedExam?.title || '',
    duration: passedExam?.duration ?? 45,
    passScore: passedExam?.pass_score ?? 5,
    description: passedExam?.description || '',
    status: passedExam?.status || 'published',
  });

  const [questions, setQuestions] = useState([]);
  const [currentQuestionId, setCurrentQuestionId] = useState(null);
  const [viewMode, setViewMode] = useState('list');
  const [isSelectModalOpen, setIsSelectModalOpen] = useState(false);
  const [isImportModalOpen, setIsImportModalOpen] = useState(false);
  const [isExportModalOpen, setIsExportModalOpen] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [alertInfo, setAlertInfo] = useState(null);
  const [lastSavedTime, setLastSavedTime] = useState('Chưa lưu');

  const showAlert = useCallback((type, message) => {
    setAlertInfo({ type, message });
    setTimeout(() => {
      setAlertInfo(null);
    }, 4000);
  }, []);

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

      const subjectLabel = data.subject
        ? data.subject.code
          ? `${data.subject.code} - ${data.subject.name}`
          : data.subject.name
        : '';

      setExamInfo({
        id: data.id,
        code: data.code || `EX-${data.id}`,
        subjectId: data.subject_id,
        subject: subjectLabel,
        title: data.title || '',
        duration: data.duration ?? 45,
        passScore: data.pass_score ?? 5,
        description: data.description || '',
        status: data.status || 'published',
      });

      const loaded = Array.isArray(data.questions)
        ? data.questions.map(mapApiQuestionToEditItem)
        : [];
      setQuestions(loaded);
      setCurrentQuestionId(loaded[0]?.id ?? null);
      if (data.updated_at) {
        setLastSavedTime(
          new Date(data.updated_at).toLocaleTimeString('vi-VN', {
            hour: '2-digit',
            minute: '2-digit',
          })
        );
      }
    } catch (error) {
      showAlert('error', getApiErrorMessage(error, 'Không thể tải dữ liệu đề thi.'));
    } finally {
      setIsLoading(false);
    }
  }, [examId, showAlert]);

  useEffect(() => {
    fetchExamDetail();
  }, [fetchExamDetail]);

  const currentQuestion = useMemo(() => {
    return questions.find((q) => q.id === currentQuestionId) || questions[0] || null;
  }, [questions, currentQuestionId]);

  const currentIndex = useMemo(() => {
    if (!currentQuestion) return 0;
    return Math.max(0, questions.findIndex((q) => q.id === currentQuestion.id));
  }, [questions, currentQuestion]);

  const existingQuestionIds = useMemo(
    () => questions.filter((q) => q.questionId).map((q) => q.questionId),
    [questions]
  );

  // Cập nhật thông tin chung
  const handleMetadataChange = (field, value) => {
    setExamInfo((prev) => ({ ...prev, [field]: value }));
  };

  // Cập nhật nội dung câu hỏi trong single editor
  const handleStemChange = (newStem) => {
    if (!currentQuestion) return;
    setQuestions((prev) =>
      prev.map((q) =>
        q.id === currentQuestion.id
          ? {
              ...q,
              stem: newStem,
              isCompleted: Boolean(newStem && q.correctOption),
              isDirty: true,
            }
          : q
      )
    );
  };

  // Cập nhật nội dung đáp án trong single editor
  const handleOptionChange = (optionId, newText) => {
    if (!currentQuestion) return;
    setQuestions((prev) =>
      prev.map((q) => {
        if (q.id !== currentQuestion.id) return q;
        return {
          ...q,
          isDirty: true,
          options: q.options.map((opt) =>
            opt.id === optionId ? { ...opt, text: newText } : opt
          ),
        };
      })
    );
  };

  // Chọn đáp án đúng trong single editor
  const handleSelectCorrectOption = (optionId) => {
    if (!currentQuestion) return;
    setQuestions((prev) =>
      prev.map((q) => {
        if (q.id !== currentQuestion.id) return q;
        return {
          ...q,
          correctOption: optionId,
          isCompleted: Boolean(q.stem),
          isDirty: true,
          options: q.options.map((opt) => ({
            ...opt,
            isCorrect: opt.id === optionId,
          })),
        };
      })
    );
  };

  // Chọn đáp án đúng trực tiếp từ danh sách
  const handleSelectCorrectOptionInList = (questionId, optionId) => {
    setQuestions((prev) =>
      prev.map((q) => {
        if (q.id !== questionId) return q;
        return {
          ...q,
          correctOption: optionId,
          isCompleted: Boolean(q.stem),
          isDirty: true,
          options: q.options.map((opt) => ({
            ...opt,
            isCorrect: opt.id === optionId,
          })),
        };
      })
    );
    showAlert('success', `Đã đánh dấu đáp án đúng là (${optionId}). Nhấn "Lưu thay đổi" để cập nhật lên CSDL.`);
  };

  // Thêm các câu hỏi thật chọn từ Ngân hàng câu hỏi
  const handleAddFromQuestionBank = (selectedBankQuestions) => {
    const currentLen = questions.length;
    const newItems = selectedBankQuestions.map((bq, i) => {
      const num = currentLen + i + 1;
      const options = OPTION_KEYS.map((letter, idx) => {
        const opt = bq.options?.[idx];
        return {
          id: letter,
          answerId: opt?.id || null,
          text: opt?.text || '',
          isCorrect: Boolean(opt?.isCorrect),
        };
      });
      const correctOpt = options.find((o) => o.isCorrect)?.id || 'A';

      return {
        id: bq.id,
        questionId: bq.id,
        number: num,
        score: 1,
        difficulty: bq.difficulty || 'medium',
        type: 'Trắc nghiệm 4 đáp án',
        points: '1.00 Điểm',
        bloom: bq.bloom || 'Trung bình (Thông hiểu)',
        stem: bq.content || '',
        correctOption: correctOpt,
        isCompleted: true,
        isDirty: false,
        options,
      };
    });

    setQuestions((prev) => [...prev, ...newItems]);
    const firstAddedId = newItems[0]?.id;
    if (firstAddedId) {
      setCurrentQuestionId(firstAddedId);
      if (viewMode === 'list') {
        setTimeout(() => {
          document.getElementById(`exam-question-${firstAddedId}`)?.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
          });
        }, 120);
      }
    }
    showAlert(
      'success',
      `Đã thêm ${newItems.length} câu hỏi từ Ngân hàng câu hỏi. Nhấn "Lưu thay đổi" để đồng bộ lên CSDL.`
    );
  };

  // Gỡ câu hỏi khỏi đề thi
  const handleRemoveQuestion = (targetId) => {
    const filtered = questions
      .filter((q) => q.id !== targetId)
      .map((q, idx) => ({ ...q, number: idx + 1 }));

    setQuestions(filtered);
    if (currentQuestionId === targetId) {
      setCurrentQuestionId(filtered[0]?.id ?? null);
    }
    showAlert('success', 'Đã gỡ câu hỏi khỏi đề thi. Nhấn "Lưu thay đổi" để lưu lên CSDL.');
  };

  const handlePrevQuestion = () => {
    if (currentIndex > 0) {
      const prevId = questions[currentIndex - 1].id;
      setCurrentQuestionId(prevId);
      if (viewMode === 'list') {
        document.getElementById(`exam-question-${prevId}`)?.scrollIntoView({
          behavior: 'smooth',
          block: 'center',
        });
      }
    }
  };

  const handleNextQuestion = () => {
    if (currentIndex < questions.length - 1) {
      const nextId = questions[currentIndex + 1].id;
      setCurrentQuestionId(nextId);
      if (viewMode === 'list') {
        document.getElementById(`exam-question-${nextId}`)?.scrollIntoView({
          behavior: 'smooth',
          block: 'center',
        });
      }
    }
  };

  const handleSelectQuestionFromMatrix = (qId) => {
    setCurrentQuestionId(qId);
    if (viewMode === 'list') {
      document.getElementById(`exam-question-${qId}`)?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
    }
  };

  const handleEditDetail = (qId) => {
    setCurrentQuestionId(qId);
    setViewMode('editor');
    window.scrollTo({ top: 320, behavior: 'smooth' });
  };

  // Lưu thay đổi đề thi + đồng bộ câu hỏi lên API thật
  const handleSave = async ({ silent = false } = {}) => {
    if (!examInfo.title?.trim()) {
      showAlert('error', 'Vui lòng nhập tên đề thi.');
      return false;
    }

    const durationNum = Number(examInfo.duration);
    if (Number.isNaN(durationNum) || durationNum < 1) {
      showAlert('error', 'Thời gian làm bài phải lớn hơn 0 phút.');
      return false;
    }

    setIsSaving(true);
    try {
      const targetExamId = examInfo.id || examId;

      // 1. Cập nhật thông tin chung của đề thi
      await examService.updateExam(targetExamId, {
        title: examInfo.title.trim(),
        description: examInfo.description?.trim() || null,
        duration: durationNum,
        pass_score: Number(examInfo.passScore ?? 5),
        status: 'published',
      });

      // 2. Đồng bộ nội dung câu hỏi nếu có sửa trực tiếp hoặc tạo câu mới chưa có questionId
      const resolvedQuestions = [];
      for (const q of questions) {
        let resolvedQuestionId = q.questionId;
        const answersPayload = q.options.slice(0, 4).map((opt, idx) => ({
          content: opt.text?.trim() || `Phương án ${OPTION_KEYS[idx]}`,
          is_correct: Boolean(opt.isCorrect),
          order: idx + 1,
        }));

        if (!resolvedQuestionId && examInfo.subjectId && q.stem?.trim()) {
          const createdQ = await questionService.createQuestion({
            subject_id: examInfo.subjectId,
            content: q.stem.trim(),
            difficulty: q.difficulty || 'medium',
            status: 'active',
            answers: answersPayload,
          });
          resolvedQuestionId = createdQ?.data?.id;
        } else if (resolvedQuestionId && q.isDirty && q.stem?.trim()) {
          await questionService.updateQuestion(resolvedQuestionId, {
            content: q.stem.trim(),
            answers: answersPayload,
          });
        }

        if (resolvedQuestionId) {
          resolvedQuestions.push({
            ...q,
            id: resolvedQuestionId,
            questionId: resolvedQuestionId,
            isDirty: false,
          });
        }
      }

      // 3. Đồng bộ danh sách câu hỏi gắn vào đề thi (exam_questions)
      const scorePerQuestion =
        resolvedQuestions.length > 0
          ? Number((10 / resolvedQuestions.length).toFixed(2))
          : 1;

      await examService.syncQuestions(
        targetExamId,
        resolvedQuestions.map((q, idx) => ({
          question_id: q.questionId,
          score: q.score || scorePerQuestion,
          order: idx + 1,
        }))
      );

      setQuestions(
        resolvedQuestions.map((q, idx) => ({ ...q, number: idx + 1 }))
      );

      const now = new Date();
      setLastSavedTime(
        `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
      );

      if (!silent) {
        showAlert('success', 'Đã lưu toàn bộ thông tin đề thi và danh sách câu hỏi lên CSDL!');
      }
      return true;
    } catch (error) {
      showAlert('error', getApiErrorMessage(error, 'Không thể lưu thay đổi đề thi.'));
      return false;
    } finally {
      setIsSaving(false);
    }
  };

  // Lưu & Xuất bản đề thi lên API thật
  const handlePublish = async () => {
    if (questions.length === 0) {
      showAlert('error', 'Đề thi cần có ít nhất 1 câu hỏi trước khi xuất bản.');
      return;
    }

    const saved = await handleSave({ silent: true });
    if (!saved) return;

    setIsSaving(true);
    try {
      const targetExamId = examInfo.id || examId;
      setExamInfo((prev) => ({ ...prev, status: 'published' }));
      showAlert('success', 'Đề thi đã được lưu thành công!');
      setTimeout(() => {
        const resolvedSub = subjectId || examInfo.subjectId;
        navigate(
          resolvedSub
            ? `${portalPrefix}/exams/${resolvedSub}/detail/${targetExamId}`
            : `${portalPrefix}/exams/detail/${targetExamId}`
        );
      }, 900);
    } catch (error) {
      showAlert('error', getApiErrorMessage(error, 'Không thể xuất bản đề thi.'));
    } finally {
      setIsSaving(false);
    }
  };

  const handleImportSuccess = (result) => {
    const importedCount = result?.importedCount ?? 0;
    const fileName = result?.fileName || 'Excel';
    const updatedExam = result?.exam;

    if (updatedExam && Array.isArray(updatedExam.questions)) {
      const mapped = updatedExam.questions.map(mapApiQuestionToEditItem);
      setQuestions(mapped);
      setCurrentQuestionId(mapped[0]?.id ?? null);
    } else {
      fetchExamDetail();
    }

    const now = new Date();
    setLastSavedTime(
      `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    );
    showAlert(
      'success',
      result?.message || `Đã nhập và lưu thành công ${importedCount} câu hỏi từ "${fileName}" vào đề thi!`
    );
  };

  const handleBack = () => {
    const resolvedSub = subjectId || examInfo.subjectId;
    navigate(resolvedSub ? `${portalPrefix}/exams/${resolvedSub}/list` : `${portalPrefix}/exams`);
  };

  return (
    <div className="ee-page-wrapper">
      {/* 1. Thanh Header / Status trên cùng */}
      <ExamEditHeaderBar
        exam={examInfo}
        totalQuestions={questions.length}
        onBack={handleBack}
        onImportFile={() => setIsImportModalOpen(true)}
        onExportFile={() => setIsExportModalOpen(true)}
        onSave={() => handleSave()}
      />

      {/* Thông báo Alert Toast */}
      {alertInfo && (
        <div
          style={{
            maxWidth: '1280px',
            margin: '16px auto 0',
            padding: '10px 24px',
            borderRadius: '6px',
            fontSize: '14px',
            background: alertInfo.type === 'error' ? '#FEE2E2' : '#DCFCE7',
            color: alertInfo.type === 'error' ? '#991B1B' : '#166534',
            border: `1px solid ${alertInfo.type === 'error' ? '#FCA5A5' : '#86EFAC'}`,
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            zIndex: 10,
          }}
        >
          <span>{alertInfo.type === 'error' ? '⚠️' : '✅'}</span>
          <span>{alertInfo.message}</span>
        </div>
      )}

      {/* 2. MAIN 2-COLUMN WORKSPACE */}
      <main className="ee-workspace-container">
        <div className="ee-col-left">
          {/* BLOCK 1: OVERVIEW METADATA */}
          <ExamEditMetadataCard
            examInfo={examInfo}
            onChange={handleMetadataChange}
          />

          {/* THANH CHUYỂN ĐỔI CHẾ ĐỘ HIỂN THỊ */}
          <div className="ee-view-tabs">
            <button
              type="button"
              className={`ee-view-tab ${viewMode === 'list' ? 'active' : ''}`}
              onClick={() => setViewMode('list')}
            >
              <IconFileText width={16} height={16} color="currentColor" />
              <span>Danh sách toàn bộ câu hỏi ({questions.length} câu)</span>
            </button>

            <button
              type="button"
              className={`ee-view-tab ${viewMode === 'editor' ? 'active' : ''}`}
              disabled={questions.length === 0}
              onClick={() => setViewMode('editor')}
            >
              <IconEdit width={15} height={15} color="currentColor" />
              <span>
                Soạn thảo chi tiết {questions.length > 0 ? `(Câu ${currentIndex + 1})` : ''}
              </span>
            </button>
          </div>

          {/* BLOCK 2: NỘI DUNG */}
          {isLoading ? (
            <div className="ee-card" style={{ textAlign: 'center', color: '#64748B', padding: '32px' }}>
              Đang tải thông tin và danh sách câu hỏi của đề thi...
            </div>
          ) : viewMode === 'list' ? (
            <ExamEditQuestionList
              questions={questions}
              currentQuestionId={currentQuestionId}
              onSelectQuestion={setCurrentQuestionId}
              onEditDetail={handleEditDetail}
              onRemoveQuestion={handleRemoveQuestion}
              onSelectCorrectOption={handleSelectCorrectOptionInList}
              onOpenSelectModal={() => setIsSelectModalOpen(true)}
            />
          ) : currentQuestion ? (
            <ExamEditQuestionEditor
              question={currentQuestion}
              onStemChange={handleStemChange}
              onOptionChange={handleOptionChange}
              onSelectCorrectOption={handleSelectCorrectOption}
            />
          ) : (
            <div className="ee-card" style={{ textAlign: 'center', color: '#64748B', padding: '32px' }}>
              Đề thi chưa có câu hỏi nào. Hãy bấm &ldquo;Thêm câu hỏi&rdquo; để chọn từ Ngân hàng câu hỏi.
            </div>
          )}
        </div>

        {/* CỘT PHẢI: QUESTION MATRIX PALETTE */}
        <div className="ee-col-right">
          <ExamEditMatrixSidebar
            questions={questions}
            currentQuestionId={currentQuestionId}
            onSelectQuestion={handleSelectQuestionFromMatrix}
            onAddQuestion={() => setIsSelectModalOpen(true)}
          />
        </div>
      </main>

      {/* 3. BOTTOM ACTION BAR */}
      <ExamEditBottomBar
        currentIndex={currentIndex}
        totalQuestions={questions.length}
        onPrev={handlePrevQuestion}
        onNext={handleNextQuestion}
        onPublish={handlePublish}
        lastSavedTime={isSaving ? 'Đang lưu...' : lastSavedTime}
      />

      {/* 4. POPUP: CHỌN CÂU HỎI TỪ NGÂN HÀNG CÂU HỎI */}
      <SelectQuestionsModal
        isOpen={isSelectModalOpen}
        onClose={() => setIsSelectModalOpen(false)}
        onAddSelected={handleAddFromQuestionBank}
        existingCount={questions.length}
        subjectId={examInfo.subjectId}
        subjectName={examInfo.subject}
        existingQuestionIds={existingQuestionIds}
      />

      {/* 5. POPUP: NHẬP FILE EXCEL / WORD ĐỀ THI */}
      <ImportExamFileModal
        isOpen={isImportModalOpen}
        onClose={() => setIsImportModalOpen(false)}
        onImportSuccess={handleImportSuccess}
        currentCount={questions.length}
        templateType="exam"
        examId={examInfo.id || examId}
        subjectId={examInfo.subjectId}
      />

      {/* 6. POPUP: XUẤT ĐỀ THI RA WORD / EXCEL (NHIỀU MÃ ĐỀ) */}
      <ExportExamModal
        isOpen={isExportModalOpen}
        onClose={() => setIsExportModalOpen(false)}
        exam={{ id: examInfo.id || examId, code: examInfo.code, title: examInfo.title }}
        onExportSuccess={(filename) =>
          showAlert('success', `Đã xuất đề thi thành công: ${filename}`)
        }
      />
    </div>
  );
}
