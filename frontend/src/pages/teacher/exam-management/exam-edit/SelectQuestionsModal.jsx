import React, { useState, useMemo, useEffect } from 'react';
import {
  IconSearch,
  IconCheck,
  IconPlus,
} from '../../../../components/ui/icons';
import { questionService } from '../../../../services/questionService';
import { subjectService } from '../../../../services/subjectService';

const DIFFICULTY_OPTIONS = [
  { value: 'all', label: 'Tất cả mức độ' },
  { value: 'easy', label: 'Dễ (Nhận biết)' },
  { value: 'medium', label: 'Trung bình (Thông hiểu)' },
  { value: 'hard', label: 'Khó (Vận dụng)' },
];

const DIFF_META = {
  easy: { bloom: 'Dễ (Nhận biết)', bloomType: 'nhan-biet' },
  medium: { bloom: 'Trung bình (Thông hiểu)', bloomType: 'thong-hieu' },
  hard: { bloom: 'Khó (Vận dụng)', bloomType: 'vd-cao' },
};

const OPTION_KEYS = ['A', 'B', 'C', 'D'];

/**
 * SelectQuestionsModal
 * Popup chọn câu hỏi thật từ Ngân hàng câu hỏi theo môn học của đề thi
 */
export default function SelectQuestionsModal({
  isOpen,
  onClose,
  onAddSelected,
  existingCount = 0,
  subjectId = null,
  subjectName = '',
  existingQuestionIds = [],
}) {
  const [bankQuestions, setBankQuestions] = useState([]);
  const [chapters, setChapters] = useState([]);
  const [isLoading, setIsLoading] = useState(false);

  const [searchTerm, setSearchTerm] = useState('');
  const [selectedChapter, setSelectedChapter] = useState('all');
  const [selectedDifficulty, setSelectedDifficulty] = useState('all');
  const [selectedIds, setSelectedIds] = useState(new Set());

  useEffect(() => {
    if (!isOpen || !subjectId) return;
    let active = true;
    setIsLoading(true);
    setSelectedIds(new Set());

    Promise.all([
      questionService.getQuestions({ subject_id: subjectId, per_page: 100 }),
      subjectService.getChapters(subjectId),
    ])
      .then(([qRes, cRes]) => {
        if (!active) return;
        const rows = Array.isArray(qRes?.data) ? qRes.data : [];
        const mapped = rows.map((q) => {
          const diff = DIFF_META[q.difficulty] || DIFF_META.medium;
          const answers = Array.isArray(q.answers)
            ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
            : [];

          return {
            id: q.id,
            code: `Q-${String(q.id).padStart(4, '0')}`,
            difficulty: q.difficulty || 'medium',
            bloom: diff.bloom,
            bloomType: diff.bloomType,
            chapterId: q.chapter_id ? String(q.chapter_id) : '',
            chapter: q.chapter?.name || 'Không phân chương',
            author: q.creator?.name || 'Giảng viên',
            content: q.content || '',
            options: answers.slice(0, 4).map((ans, idx) => ({
              id: ans.id,
              key: OPTION_KEYS[idx] || String(idx + 1),
              text: ans.content || '',
              isCorrect: Boolean(ans.is_correct),
            })),
          };
        });

        setBankQuestions(mapped);
        setChapters(Array.isArray(cRes?.data) ? cRes.data : []);
      })
      .catch(() => {
        if (active) {
          setBankQuestions([]);
          setChapters([]);
        }
      })
      .finally(() => {
        if (active) setIsLoading(false);
      });

    return () => {
      active = false;
    };
  }, [isOpen, subjectId]);

  const filteredQuestions = useMemo(() => {
    const existingSet = new Set(existingQuestionIds.map(Number));

    return bankQuestions.filter((q) => {
      if (existingSet.has(Number(q.id))) return false;

      const matchSearch =
        !searchTerm.trim() ||
        q.content?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        q.code?.toLowerCase().includes(searchTerm.toLowerCase());

      const matchChapter =
        selectedChapter === 'all' || String(q.chapterId) === String(selectedChapter);

      const matchDifficulty =
        selectedDifficulty === 'all' || q.difficulty === selectedDifficulty;

      return matchSearch && matchChapter && matchDifficulty;
    });
  }, [bankQuestions, existingQuestionIds, searchTerm, selectedChapter, selectedDifficulty]);

  if (!isOpen) return null;

  const handleToggleSelect = (qId) => {
    setSelectedIds((prev) => {
      const next = new Set(prev);
      if (next.has(qId)) {
        next.delete(qId);
      } else {
        next.add(qId);
      }
      return next;
    });
  };

  const handleToggleSelectAll = () => {
    if (selectedIds.size === filteredQuestions.length && filteredQuestions.length > 0) {
      setSelectedIds(new Set());
    } else {
      setSelectedIds(new Set(filteredQuestions.map((q) => q.id)));
    }
  };

  const handleConfirmAdd = () => {
    const selectedList = bankQuestions.filter((q) => selectedIds.has(q.id));
    if (selectedList.length > 0) {
      onAddSelected(selectedList);
      setSelectedIds(new Set());
      onClose();
    }
  };

  const isAllSelected =
    filteredQuestions.length > 0 && selectedIds.size === filteredQuestions.length;

  return (
    <div className="ee-modal-backdrop" onClick={onClose} role="dialog" aria-modal="true">
      <div
        className="ee-modal-container"
        onClick={(e) => e.stopPropagation()}
        aria-labelledby="select-questions-title"
      >
        {/* 1. MODAL HEADER */}
        <div className="ee-modal-header">
          <div className="ee-modal-header-left">
            <h2 id="select-questions-title" className="ee-modal-title">
              Chọn câu hỏi từ Ngân hàng câu hỏi
            </h2>
            <div className="ee-modal-subrow">
              <span className="ee-modal-badge">
                Môn: {subjectName || 'Chưa xác định'}
              </span>
              <span className="ee-modal-subtext">
                Kho câu hỏi có sẵn • Hiện có trong đề: {existingCount} câu
              </span>
            </div>
          </div>

          <button
            type="button"
            className="ee-modal-close-btn"
            onClick={onClose}
            aria-label="Đóng popup"
            title="Đóng popup (Esc)"
          >
            ✕
          </button>
        </div>

        {/* 2. FILTER & SEARCH TOOLBAR */}
        <div className="ee-modal-toolbar">
          <div className="ee-modal-search-box">
            <IconSearch width={16} height={16} color="#76777D" />
            <input
              type="text"
              placeholder="Tìm kiếm nội dung câu hỏi hoặc mã câu (Q-0001)..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="ee-modal-search-input"
            />
            {searchTerm && (
              <button
                type="button"
                className="ee-modal-clear-search"
                onClick={() => setSearchTerm('')}
              >
                ✕
              </button>
            )}
          </div>

          <div className="ee-modal-filters">
            <select
              value={selectedChapter}
              onChange={(e) => setSelectedChapter(e.target.value)}
              className="ee-modal-select"
            >
              <option value="all">Tất cả các chương</option>
              {chapters.map((chap) => (
                <option key={chap.id} value={String(chap.id)}>
                  {chap.name}
                </option>
              ))}
            </select>

            <select
              value={selectedDifficulty}
              onChange={(e) => setSelectedDifficulty(e.target.value)}
              className="ee-modal-select"
            >
              {DIFFICULTY_OPTIONS.map((lvl) => (
                <option key={lvl.value} value={lvl.value}>
                  {lvl.label}
                </option>
              ))}
            </select>
          </div>
        </div>

        {/* 3. SELECTION CONTROL STRIP */}
        <div className="ee-modal-selection-strip">
          <label className="ee-modal-checkbox-label">
            <input
              type="checkbox"
              checked={isAllSelected}
              onChange={handleToggleSelectAll}
              disabled={filteredQuestions.length === 0 || isLoading}
            />
            <span className="ee-modal-select-all-text">
              {isAllSelected ? 'Bỏ chọn tất cả' : `Chọn tất cả (${filteredQuestions.length} câu)`}
            </span>
          </label>

          <div className="ee-modal-selected-badge">
            <span>Đã chọn:</span>
            <strong>{selectedIds.size} câu hỏi</strong>
          </div>
        </div>

        {/* 4. SCROLLABLE QUESTION LIST */}
        <div className="ee-modal-question-list">
          {isLoading ? (
            <div className="ee-modal-empty-state">
              <p className="ee-modal-empty-text">Đang tải câu hỏi từ Ngân hàng câu hỏi...</p>
            </div>
          ) : filteredQuestions.length === 0 ? (
            <div className="ee-modal-empty-state">
              <span className="ee-modal-empty-icon">🔍</span>
              <p className="ee-modal-empty-text">
                {bankQuestions.length === 0
                  ? 'Ngân hàng câu hỏi của môn học này chưa có câu hỏi nào.'
                  : 'Không có thêm câu hỏi nào phù hợp (hoặc tất cả đã có trong đề).'}
              </p>
              {(searchTerm || selectedChapter !== 'all' || selectedDifficulty !== 'all') && (
                <button
                  type="button"
                  className="ee-modal-btn-reset"
                  onClick={() => {
                    setSearchTerm('');
                    setSelectedChapter('all');
                    setSelectedDifficulty('all');
                  }}
                >
                  Đặt lại bộ lọc
                </button>
              )}
            </div>
          ) : (
            filteredQuestions.map((q) => {
              const isSelected = selectedIds.has(q.id);
              return (
                <div
                  key={q.id}
                  className={`ee-modal-q-card ${isSelected ? 'is-selected' : ''}`}
                  onClick={() => handleToggleSelect(q.id)}
                >
                  <div className="ee-modal-q-header">
                    <div className="ee-modal-q-header-left">
                      <input
                        type="checkbox"
                        checked={isSelected}
                        onChange={() => {}}
                        className="ee-modal-q-checkbox"
                      />
                      <span className="ee-modal-q-code">{q.code}</span>
                      <span className={`ee-modal-q-bloom bloom-${q.bloomType || 'default'}`}>
                        {q.bloom}
                      </span>
                      <span className="ee-modal-q-chapter">{q.chapter}</span>
                    </div>

                    <span className="ee-modal-q-author">Tác giả: {q.author}</span>
                  </div>

                  <p className="ee-modal-q-content">{q.content}</p>

                  {q.options && q.options.length > 0 && (
                    <div className="ee-modal-options-grid">
                      {q.options.map((opt) => (
                        <div
                          key={opt.key}
                          className={`ee-modal-option-item ${opt.isCorrect ? 'is-correct' : ''}`}
                        >
                          <span className="ee-modal-opt-letter">{opt.key}</span>
                          <span className="ee-modal-opt-text">{opt.text}</span>
                          {opt.isCorrect && (
                            <span className="ee-modal-opt-correct-icon" title="Đáp án đúng">
                              <IconCheck width={12} height={12} color="#059669" />
                            </span>
                          )}
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              );
            })
          )}
        </div>

        {/* 5. MODAL FOOTER */}
        <div className="ee-modal-footer">
          <div className="ee-modal-footer-hint">
            <span>
              {selectedIds.size > 0
                ? `Đã chọn ${selectedIds.size} câu hỏi để bổ sung vào đề`
                : 'Chọn các câu hỏi từ ngân hàng để thêm vào đề thi'}
            </span>
          </div>

          <div className="ee-modal-footer-actions">
            <button
              type="button"
              className="ee-modal-btn-cancel"
              onClick={onClose}
            >
              Hủy bỏ
            </button>

            <button
              type="button"
              className="ee-modal-btn-submit"
              disabled={selectedIds.size === 0}
              onClick={handleConfirmAdd}
            >
              <IconPlus width={15} height={15} color="#FFFFFF" />
              <span>
                Thêm {selectedIds.size > 0 ? `${selectedIds.size} câu hỏi` : ''} vào đề thi
              </span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
