import React, { useState, useEffect, useMemo } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  IconShuffle,
  IconClose,
  IconCheck,
  IconAlertTriangle,
  IconFolder,
  IconSliders,
  IconPlus,
} from '../../../../components/ui/icons';
import { examService } from '../../../../services/examService';
import { questionService } from '../../../../services/questionService';
import { subjectService } from '../../../../services/subjectService';
import { getApiErrorMessage } from '../../../../services/apiClient';
import './auto-shuffle-modal.css';

const DIFFICULTIES = [
  { key: 'easy', label: 'Dễ', colorClass: 'level-nhan-biet' },
  { key: 'medium', label: 'Trung bình', colorClass: 'level-thong-hieu' },
  { key: 'hard', label: 'Khó', colorClass: 'level-vd-cao' },
];

/**
 * AutoShuffleModal
 * Modal cấu hình và thực hiện Trộn đề thi tự động từ Ngân hàng câu hỏi thật:
 * - Tải thống kê kho câu hỏi khả dụng theo từng Chương × Mức độ (Dễ / Trung bình / Khó)
 * - Cho phép chọn nơi lưu đề thi trong Quản lý đề thi (Môn học & Chương, hỗ trợ tạo mới trực tiếp)
 * - Lưu trực tiếp vào Quản lý đề thi qua POST /api/v1/teacher/exams/auto-generate
 */
export default function AutoShuffleModal({ isOpen, onClose, subject = {} }) {
  const navigate = useNavigate();

  const numericSubjectId =
    subject?.subjectId && /^\d+$/.test(String(subject.subjectId))
      ? Number(subject.subjectId)
      : subject?.id && /^\d+$/.test(String(subject.id))
        ? Number(subject.id)
        : null;

  const subjectName = subject?.title || subject?.name || 'Môn học';
  const subjectCode = subject?.code || '';

  // Thông số cơ bản của đề thi
  const [examTitle, setExamTitle] = useState('');
  const [duration, setDuration] = useState(45);
  const [passScore, setPassScore] = useState(5);
  const [examStatus, setExamStatus] = useState('draft');

  // Vị trí lưu đề thi trong Quản lý đề thi (Môn học & Chương đích)
  const [targetSubjects, setTargetSubjects] = useState([]);
  const [targetSubjectId, setTargetSubjectId] = useState('');
  const [targetChapters, setTargetChapters] = useState([]);
  const [targetChapterId, setTargetChapterId] = useState('');
  const [isLoadingTargetChapters, setIsLoadingTargetChapters] = useState(false);

  // Form tạo nhanh Môn học trực tiếp trong modal
  const [isAddingSubject, setIsAddingSubject] = useState(false);
  const [newSubjectCode, setNewSubjectCode] = useState('');
  const [newSubjectName, setNewSubjectName] = useState('');
  const [isCreatingSubject, setIsCreatingSubject] = useState(false);

  // Form tạo nhanh Chương trực tiếp trong modal
  const [isAddingChapter, setIsAddingChapter] = useState(false);
  const [newChapterName, setNewChapterName] = useState('');
  const [isCreatingChapter, setIsCreatingChapter] = useState(false);

  // Dữ liệu thống kê thật từ kho câu hỏi nguồn
  const [availability, setAvailability] = useState(null);
  const [isLoadingStats, setIsLoadingStats] = useState(false);

  // Ma trận lựa chọn theo từng dòng (chapterId hoặc 'unassigned'): { selected, easy, medium, hard }
  const [rowConfigs, setRowConfigs] = useState({});

  // Trạng thái submit & kết quả
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const [createdExam, setCreatedExam] = useState(null);
  const [isSuccess, setIsSuccess] = useState(false);

  // Tải kho câu hỏi thực tế & danh sách môn đích mỗi khi mở modal
  useEffect(() => {
    if (!isOpen) return;

    setExamTitle(subjectName ? `Đề kiểm tra ${subjectName}` : 'Đề kiểm tra tự động');
    setSubmitError('');
    setIsSuccess(false);
    setCreatedExam(null);
    setIsAddingSubject(false);
    setIsAddingChapter(false);
    setNewSubjectCode('');
    setNewSubjectName('');
    setNewChapterName('');
    setTargetSubjectId(numericSubjectId ? String(numericSubjectId) : '');
    setTargetChapterId('');

    let active = true;

    // 1. Tải danh sách tất cả Môn học để chọn nơi lưu đề
    subjectService
      .getSubjects({ per_page: 100 })
      .then((res) => {
        if (!active) return;
        const rows = Array.isArray(res?.data) ? res.data : [];
        setTargetSubjects(rows);
        if (!numericSubjectId && rows.length > 0) {
          setTargetSubjectId(String(rows[0].id));
        }
      })
      .catch(() => {
        if (active) setTargetSubjects([]);
      });

    // 2. Tải thống kê kho câu hỏi nguồn để rút đề
    if (!numericSubjectId) {
      setAvailability(null);
      setRowConfigs({});
      return () => {
        active = false;
      };
    }

    setIsLoadingStats(true);
    questionService
      .getRandomStats(numericSubjectId)
      .then((res) => {
        if (!active) return;
        const stats = res?.data || null;
        setAvailability(stats);

        const initial = {};
        const rows = Array.isArray(stats?.chapters) ? stats.chapters : [];
        rows.forEach((ch) => {
          initial[String(ch.id)] = {
            selected: ch.total > 0,
            easy: Math.min(2, ch.easy || 0),
            medium: Math.min(2, ch.medium || 0),
            hard: Math.min(1, ch.hard || 0),
          };
        });

        if ((stats?.unassigned?.total || 0) > 0) {
          initial.unassigned = {
            selected: rows.every((ch) => ch.total === 0),
            easy: Math.min(2, stats.unassigned.easy || 0),
            medium: Math.min(2, stats.unassigned.medium || 0),
            hard: Math.min(1, stats.unassigned.hard || 0),
          };
        }

        setRowConfigs(initial);
      })
      .catch((err) => {
        if (active) {
          setAvailability(null);
          setSubmitError(getApiErrorMessage(err, 'Không thể tải thống kê kho câu hỏi.'));
        }
      })
      .finally(() => {
        if (active) setIsLoadingStats(false);
      });

    return () => {
      active = false;
    };
  }, [isOpen, numericSubjectId, subjectName]);

  // Tải danh sách Chương mỗi khi thay đổi Môn học lưu đề
  useEffect(() => {
    if (!isOpen || !targetSubjectId || !/^\d+$/.test(String(targetSubjectId))) {
      setTargetChapters([]);
      setTargetChapterId('');
      return;
    }

    let active = true;
    setIsLoadingTargetChapters(true);

    subjectService
      .getChapters(Number(targetSubjectId))
      .then((res) => {
        if (!active) return;
        const rows = Array.isArray(res?.data) ? res.data : [];
        setTargetChapters(rows);
        setTargetChapterId((prev) =>
          rows.some((ch) => String(ch.id) === String(prev)) ? prev : ''
        );
      })
      .catch(() => {
        if (active) {
          setTargetChapters([]);
          setTargetChapterId('');
        }
      })
      .finally(() => {
        if (active) setIsLoadingTargetChapters(false);
      });

    return () => {
      active = false;
    };
  }, [isOpen, targetSubjectId]);

  // Tạo nhanh Môn học mới trực tiếp trong modal
  const handleQuickCreateSubject = async () => {
    const code = newSubjectCode.trim().toUpperCase();
    const name = newSubjectName.trim();

    if (!code || !name) {
      setSubmitError('Vui lòng nhập đầy đủ Mã môn và Tên môn để tạo mới.');
      return;
    }

    setSubmitError('');
    setIsCreatingSubject(true);
    try {
      const res = await subjectService.createSubject({ code, name });
      const created = res?.data;
      if (created?.id) {
        setTargetSubjects((prev) => [created, ...prev]);
        setTargetSubjectId(String(created.id));
        setTargetChapterId('');
        setIsAddingSubject(false);
        setNewSubjectCode('');
        setNewSubjectName('');
      }
    } catch (error) {
      setSubmitError(getApiErrorMessage(error, 'Không thể tạo môn học mới.'));
    } finally {
      setIsCreatingSubject(false);
    }
  };

  // Tạo nhanh Chương mới cho Môn học lưu đề đang chọn
  const handleQuickCreateChapter = async () => {
    const name = newChapterName.trim();
    if (!targetSubjectId) {
      setSubmitError('Vui lòng chọn Môn học lưu đề trước khi tạo chương.');
      return;
    }
    if (!name) {
      setSubmitError('Vui lòng nhập Tên chương mới.');
      return;
    }

    setSubmitError('');
    setIsCreatingChapter(true);
    try {
      const res = await subjectService.createChapter(Number(targetSubjectId), { name });
      const created = res?.data;
      if (created?.id) {
        setTargetChapters((prev) => [...prev, created]);
        setTargetChapterId(String(created.id));
        setIsAddingChapter(false);
        setNewChapterName('');
      }
    } catch (error) {
      setSubmitError(getApiErrorMessage(error, 'Không thể tạo chương mới.'));
    } finally {
      setIsCreatingChapter(false);
    }
  };

  // Danh sách các hàng hiển thị (các chương + câu chưa phân chương nếu có)
  const matrixRows = useMemo(() => {
    const list = (availability?.chapters || []).map((ch) => ({
      key: String(ch.id),
      chapterId: ch.id,
      title: ch.name,
      easy: ch.easy || 0,
      medium: ch.medium || 0,
      hard: ch.hard || 0,
      total: ch.total || 0,
    }));

    if ((availability?.unassigned?.total || 0) > 0) {
      list.push({
        key: 'unassigned',
        chapterId: null,
        title: 'Câu hỏi chưa phân chương',
        easy: availability.unassigned.easy || 0,
        medium: availability.unassigned.medium || 0,
        hard: availability.unassigned.hard || 0,
        total: availability.unassigned.total || 0,
      });
    }

    return list;
  }, [availability]);

  // Kiểm tra lỗi vượt giới hạn kho ở từng dòng
  const rowErrors = useMemo(() => {
    const errors = {};
    matrixRows.forEach((row) => {
      const cfg = rowConfigs[row.key];
      if (!cfg?.selected) return;

      const over = [];
      if ((Number(cfg.easy) || 0) > row.easy) over.push(`Dễ (tối đa ${row.easy})`);
      if ((Number(cfg.medium) || 0) > row.medium) over.push(`TB (tối đa ${row.medium})`);
      if ((Number(cfg.hard) || 0) > row.hard) over.push(`Khó (tối đa ${row.hard})`);

      if (over.length > 0) {
        errors[row.key] = `Vượt kho câu hỏi: ${over.join(', ')}`;
      }
    });
    return errors;
  }, [matrixRows, rowConfigs]);

  const hasAnyError = Object.keys(rowErrors).length > 0;

  // Tổng hợp số câu theo mức độ
  const summaryStats = useMemo(() => {
    let easy = 0;
    let medium = 0;
    let hard = 0;

    matrixRows.forEach((row) => {
      const cfg = rowConfigs[row.key];
      if (!cfg?.selected) return;
      easy += Number(cfg.easy) || 0;
      medium += Number(cfg.medium) || 0;
      hard += Number(cfg.hard) || 0;
    });

    const total = easy + medium + hard;
    const base = total > 0 ? total : 1;

    return {
      easy,
      medium,
      hard,
      total,
      easyPct: total > 0 ? Math.round((easy / base) * 100) : 0,
      mediumPct: total > 0 ? Math.round((medium / base) * 100) : 0,
      hardPct: total > 0 ? Math.round((hard / base) * 100) : 0,
    };
  }, [matrixRows, rowConfigs]);

  const selectedTargetSubject = useMemo(
    () => targetSubjects.find((s) => String(s.id) === String(targetSubjectId)) || null,
    [targetSubjects, targetSubjectId]
  );

  const selectedTargetChapter = useMemo(
    () => targetChapters.find((c) => String(c.id) === String(targetChapterId)) || null,
    [targetChapters, targetChapterId]
  );

  const handleToggleRow = (key) => {
    setRowConfigs((prev) => ({
      ...prev,
      [key]: {
        ...(prev[key] || { easy: 0, medium: 0, hard: 0 }),
        selected: !prev[key]?.selected,
      },
    }));
  };

  const handleCellChange = (key, diffKey, value) => {
    if (value === '') {
      setRowConfigs((prev) => ({
        ...prev,
        [key]: {
          ...(prev[key] || { selected: true, easy: 0, medium: 0, hard: 0 }),
          selected: true,
          [diffKey]: '',
        },
      }));
      return;
    }

    const digits = String(value).replace(/\D/g, '');
    const parsed = digits === '' ? '' : Math.max(0, parseInt(digits, 10));

    setRowConfigs((prev) => ({
      ...prev,
      [key]: {
        ...(prev[key] || { selected: true, easy: 0, medium: 0, hard: 0 }),
        selected: true,
        [diffKey]: parsed,
      },
    }));
  };

  const handleCellBlur = (key, diffKey) => {
    setRowConfigs((prev) => {
      const current = prev[key];
      if (!current) return prev;
      if (current[diffKey] === '' || current[diffKey] === null || current[diffKey] === undefined) {
        return {
          ...prev,
          [key]: {
            ...current,
            [diffKey]: 0,
          },
        };
      }
      return prev;
    });
  };

  const handleSelectMaxAll = () => {
    const next = {};
    matrixRows.forEach((row) => {
      next[row.key] = {
        selected: row.total > 0,
        easy: row.easy,
        medium: row.medium,
        hard: row.hard,
      };
    });
    setRowConfigs(next);
  };

  const handleClearAllCounts = () => {
    const next = {};
    matrixRows.forEach((row) => {
      next[row.key] = {
        selected: false,
        easy: 0,
        medium: 0,
        hard: 0,
      };
    });
    setRowConfigs(next);
  };

  // Gọi API trộn đề tự động thật (tạo 1 đề thi và lưu vào đúng Môn/Chương đã chọn)
  const handleProceedShuffle = async () => {
    setSubmitError('');

    if (!numericSubjectId) {
      setSubmitError('Không xác định được môn học nguồn hợp lệ để trộn đề.');
      return;
    }

    if (!targetSubjectId) {
      setSubmitError('Vui lòng chọn môn học để lưu đề thi trong Quản lý đề thi.');
      return;
    }

    if (!examTitle.trim()) {
      setSubmitError('Vui lòng nhập tên đề thi.');
      return;
    }

    if (hasAnyError) {
      setSubmitError('Vui lòng điều chỉnh số câu hỏi không vượt quá kho câu hỏi khả dụng.');
      return;
    }

    if (summaryStats.total === 0) {
      setSubmitError('Vui lòng chọn ít nhất 1 câu hỏi trong ma trận để tiến hành trộn đề.');
      return;
    }

    const criteria = [];
    const scorePerQuestion = Number((10 / summaryStats.total).toFixed(2));

    matrixRows.forEach((row) => {
      const cfg = rowConfigs[row.key];
      if (!cfg?.selected) return;

      ['easy', 'medium', 'hard'].forEach((diffKey) => {
        const qty = Number(cfg[diffKey]) || 0;
        if (qty > 0) {
          criteria.push({
            chapter_id: row.chapterId,
            difficulty: diffKey,
            quantity: qty,
            score_per_question: scorePerQuestion,
          });
        }
      });
    });

    setIsSubmitting(true);
    try {
      const res = await examService.autoGenerateExam({
        subject_id: numericSubjectId,
        target_subject_id: Number(targetSubjectId),
        chapter_id: targetChapterId ? Number(targetChapterId) : null,
        title: examTitle.trim(),
        duration: Number(duration) || 45,
        pass_score:
          passScore === '' || Number.isNaN(Number(passScore)) ? 5 : Number(passScore),
        status: examStatus,
        variant_count: 1,
        shuffle_questions: true,
        shuffle_answers: true,
        criteria,
      });

      const payload = res?.data;
      const examObj = Array.isArray(payload?.exams) ? payload.exams[0] : payload;

      setCreatedExam(examObj || null);
      setIsSuccess(true);
    } catch (error) {
      setSubmitError(
        getApiErrorMessage(
          error,
          'Không thể trộn đề tự động. Hãy kiểm tra lại số lượng câu hỏi trong kho.'
        )
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleNavigateToDestination = () => {
    const destSubjectId = createdExam?.subject_id || Number(targetSubjectId) || numericSubjectId;
    const destChapterId = createdExam?.chapter_id || (targetChapterId ? Number(targetChapterId) : null);
    const destSubjectTitle =
      createdExam?.subject?.name || selectedTargetSubject?.name || subjectName;
    const destChapterTitle =
      createdExam?.chapter?.name || selectedTargetChapter?.name || '';

    onClose();

    if (destSubjectId && destChapterId) {
      navigate(`/teacher/exams/${destSubjectId}/chapters/${destChapterId}`, {
        state: {
          subjectTitle: destSubjectTitle,
          chapterId: destChapterId,
          chapterTitle: destChapterTitle,
        },
      });
      return;
    }

    navigate(destSubjectId ? `/teacher/exams/${destSubjectId}/list` : '/teacher/exams', {
      state: { subjectTitle: destSubjectTitle },
    });
  };

  const handleOpenExamDetail = (examId) => {
    const destSubjectId = createdExam?.subject_id || Number(targetSubjectId) || numericSubjectId;
    onClose();
    navigate(
      destSubjectId
        ? `/teacher/exams/${destSubjectId}/detail/${examId}`
        : `/teacher/exams/detail/${examId}`
    );
  };

  if (!isOpen) return null;

  const destinationSummary = [
    selectedTargetSubject?.name || subjectName,
    selectedTargetChapter?.name || 'Chung toàn môn',
  ].join(' • ');

  return (
    <div className="asm-overlay" onClick={onClose}>
      <div className="asm-container" onClick={(e) => e.stopPropagation()}>
        {/* Modal Header */}
        <div className="asm-header">
          <div className="asm-header-left">
            <div className="asm-header-icon">
              <IconShuffle width={18} height={18} color="#FFFFFF" />
            </div>
            <div>
              <h2 className="asm-title">Trộn đề thi tự động từ Ngân hàng câu hỏi</h2>
              <p className="asm-subtitle">
                Nguồn câu hỏi: <strong>{subjectName}</strong>
                {subjectCode ? ` (${subjectCode})` : ''}
                {availability?.totals
                  ? ` • Kho khả dụng: ${availability.totals.total} câu (Dễ: ${availability.totals.easy}, TB: ${availability.totals.medium}, Khó: ${availability.totals.hard})`
                  : ''}
              </p>
            </div>
          </div>
          <button type="button" className="asm-close-btn" onClick={onClose} title="Đóng">
            <IconClose width={14} height={14} color="#64748B" />
          </button>
        </div>

        {/* Modal Body */}
        <div className="asm-body">
          {isSuccess && createdExam ? (
            <div className="asm-success-card">
              <div className="asm-success-icon-wrap">
                <IconCheck width={28} height={28} color="#16A34A" />
              </div>
              <h3 className="asm-success-title">Đã trộn và lưu đề thi thành công!</h3>
              <p className="asm-success-desc">
                Đề thi gồm <strong>{summaryStats.total} câu hỏi</strong> (Dễ: {summaryStats.easy}, TB:{' '}
                {summaryStats.medium}, Khó: {summaryStats.hard}) đã được lưu vào Quản lý đề thi tại:{' '}
                <strong>
                  {createdExam.subject?.name || selectedTargetSubject?.name || subjectName}
                  {createdExam.chapter?.name
                    ? ` › ${createdExam.chapter.name}`
                    : selectedTargetChapter?.name
                      ? ` › ${selectedTargetChapter.name}`
                      : ' (Chung toàn môn)'}
                </strong>
                .
              </p>

              <div
                style={{
                  width: '100%',
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  gap: '12px',
                  padding: '12px 14px',
                  background: '#F8FAFF',
                  border: '1px solid #DCE9FF',
                  borderRadius: '8px',
                  marginTop: '12px',
                  textAlign: 'left',
                }}
              >
                <div>
                  <div style={{ fontSize: '14px', fontWeight: 600, color: '#0B1C30' }}>
                    {createdExam.title}
                  </div>
                  <div style={{ fontSize: '12.5px', color: '#64748B', marginTop: '2px' }}>
                    Mã đề: <strong>{createdExam.code}</strong> • {createdExam.total_questions} câu •{' '}
                    {createdExam.duration} phút
                  </div>
                </div>
                <button
                  type="button"
                  className="asm-btn-cancel"
                  style={{ padding: '6px 12px', fontSize: '12.5px' }}
                  onClick={() => handleOpenExamDetail(createdExam.id)}
                >
                  Xem chi tiết đề
                </button>
              </div>

              <div className="asm-footer-actions" style={{ marginTop: '18px' }}>
                <button type="button" className="asm-btn-cancel" onClick={onClose}>
                  Đóng
                </button>
                <button
                  type="button"
                  className="asm-btn-submit"
                  onClick={handleNavigateToDestination}
                >
                  <IconFolder width={14} height={14} color="#FFFFFF" />
                  <span>Mở nơi lưu trong Quản lý đề thi</span>
                </button>
              </div>
            </div>
          ) : (
            <>
              {submitError && (
                <div
                  className="asm-warning-text"
                  style={{
                    padding: '10px 14px',
                    background: '#FEF2F2',
                    border: '1px solid #FECACA',
                    borderRadius: '8px',
                    marginBottom: '14px',
                  }}
                >
                  <IconAlertTriangle width={15} height={15} color="#BA1A1A" />
                  <span>{submitError}</span>
                </div>
              )}

              {/* SECTION 1: Thông số cơ bản & Vị trí lưu trong Quản lý đề thi */}
              <div className="asm-basic-section">
                <div className="asm-basic-title">
                  <IconSliders width={15} height={15} color="#0051D5" />
                  <span>1. Thông số cơ bản & Vị trí lưu đề thi</span>
                </div>

                <div className="asm-form-list">
                  <div className="asm-form-group">
                    <label className="asm-label">
                      Tên đề thi <span className="required">*</span>
                    </label>
                    <input
                      type="text"
                      className="asm-input"
                      value={examTitle}
                      onChange={(e) => setExamTitle(e.target.value)}
                      placeholder="Ví dụ: Đề kiểm tra giữa kỳ Cơ sở dữ liệu"
                    />
                  </div>

                  {/* Chọn nơi lưu trong Quản lý đề thi (Môn học + Chương, cho phép tạo trực tiếp) */}
                  <div
                    style={{
                      padding: '12px',
                      background: '#F8FAFF',
                      border: '1px solid #DCE9FF',
                      borderRadius: '10px',
                      display: 'flex',
                      flexDirection: 'column',
                      gap: '12px',
                    }}
                  >
                    <div
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: '6px',
                        fontSize: '12.5px',
                        fontWeight: 700,
                        color: '#0051D5',
                      }}
                    >
                      <IconFolder width={14} height={14} color="#0051D5" />
                      <span>Vị trí lưu trong Quản lý đề thi</span>
                    </div>

                    <div
                      style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(2, minmax(0, 1fr))',
                        gap: '12px',
                      }}
                    >
                      {/* Môn học lưu đề */}
                      <div className="asm-form-group" style={{ minWidth: 0 }}>
                        <div
                          style={{
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            gap: '8px',
                          }}
                        >
                          <label className="asm-label" style={{ marginBottom: 0 }}>
                            Lưu vào Môn học <span className="required">*</span>
                          </label>
                          <button
                            type="button"
                            onClick={() => {
                              setIsAddingSubject((prev) => !prev);
                              setIsAddingChapter(false);
                            }}
                            style={{
                              display: 'inline-flex',
                              alignItems: 'center',
                              gap: '4px',
                              padding: '2px 8px',
                              fontSize: '11.5px',
                              fontWeight: 600,
                              color: '#0051D5',
                              background: '#EFF4FF',
                              border: '1px solid #C7DCFF',
                              borderRadius: '6px',
                              cursor: 'pointer',
                            }}
                          >
                            <IconPlus width={10} height={10} color="#0051D5" />
                            <span>Tạo môn</span>
                          </button>
                        </div>

                        <select
                          className="asm-select"
                          value={targetSubjectId}
                          onChange={(e) => {
                            setTargetSubjectId(e.target.value);
                            setTargetChapterId('');
                          }}
                        >
                          <option value="">-- Chọn môn học lưu đề --</option>
                          {targetSubjects.map((sub) => (
                            <option key={sub.id} value={String(sub.id)}>
                              {sub.code ? `${sub.code} - ${sub.name}` : sub.name}
                            </option>
                          ))}
                        </select>
                      </div>

                      {/* Chương lưu đề */}
                      <div className="asm-form-group" style={{ minWidth: 0 }}>
                        <div
                          style={{
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            gap: '8px',
                          }}
                        >
                          <label className="asm-label" style={{ marginBottom: 0 }}>
                            Lưu vào Chương / Thư mục
                          </label>
                          <button
                            type="button"
                            disabled={!targetSubjectId}
                            onClick={() => {
                              setIsAddingChapter((prev) => !prev);
                              setIsAddingSubject(false);
                            }}
                            style={{
                              display: 'inline-flex',
                              alignItems: 'center',
                              gap: '4px',
                              padding: '2px 8px',
                              fontSize: '11.5px',
                              fontWeight: 600,
                              color: targetSubjectId ? '#0051D5' : '#94A3B8',
                              background: targetSubjectId ? '#EFF4FF' : '#F1F5F9',
                              border: `1px solid ${targetSubjectId ? '#C7DCFF' : '#E2E8F0'}`,
                              borderRadius: '6px',
                              cursor: targetSubjectId ? 'pointer' : 'not-allowed',
                            }}
                          >
                            <IconPlus
                              width={10}
                              height={10}
                              color={targetSubjectId ? '#0051D5' : '#94A3B8'}
                            />
                            <span>Tạo chương</span>
                          </button>
                        </div>

                        <select
                          className="asm-select"
                          value={targetChapterId}
                          disabled={!targetSubjectId || isLoadingTargetChapters}
                          onChange={(e) => setTargetChapterId(e.target.value)}
                        >
                          <option value="">
                            {isLoadingTargetChapters
                              ? 'Đang tải danh sách chương...'
                              : 'Chung toàn môn (không gắn chương)'}
                          </option>
                          {targetChapters.map((ch) => (
                            <option key={ch.id} value={String(ch.id)}>
                              {ch.name}
                            </option>
                          ))}
                        </select>
                      </div>
                    </div>

                    {/* Inline form: Tạo nhanh Môn học mới */}
                    {isAddingSubject && (
                      <div
                        style={{
                          padding: '10px 12px',
                          background: '#FFFFFF',
                          border: '1px dashed #93C5FD',
                          borderRadius: '8px',
                          display: 'flex',
                          flexDirection: 'column',
                          gap: '8px',
                        }}
                      >
                        <div style={{ fontSize: '12px', fontWeight: 600, color: '#0B1C30' }}>
                          Tạo nhanh môn học mới trong Quản lý đề thi
                        </div>
                        <div
                          style={{
                            display: 'grid',
                            gridTemplateColumns: '140px 1fr auto auto',
                            gap: '8px',
                            alignItems: 'center',
                          }}
                        >
                          <input
                            type="text"
                            className="asm-input"
                            placeholder="Mã môn (VD: CS101)"
                            value={newSubjectCode}
                            onChange={(e) => setNewSubjectCode(e.target.value)}
                          />
                          <input
                            type="text"
                            className="asm-input"
                            placeholder="Tên môn học mới..."
                            value={newSubjectName}
                            onChange={(e) => setNewSubjectName(e.target.value)}
                          />
                          <button
                            type="button"
                            className="asm-btn-submit"
                            style={{ padding: '8px 12px', fontSize: '12.5px' }}
                            disabled={isCreatingSubject}
                            onClick={handleQuickCreateSubject}
                          >
                            {isCreatingSubject ? 'Đang tạo...' : 'Lưu môn'}
                          </button>
                          <button
                            type="button"
                            className="asm-btn-cancel"
                            style={{ padding: '8px 10px', fontSize: '12.5px' }}
                            onClick={() => setIsAddingSubject(false)}
                          >
                            Hủy
                          </button>
                        </div>
                      </div>
                    )}

                    {/* Inline form: Tạo nhanh Chương mới */}
                    {isAddingChapter && (
                      <div
                        style={{
                          padding: '10px 12px',
                          background: '#FFFFFF',
                          border: '1px dashed #93C5FD',
                          borderRadius: '8px',
                          display: 'flex',
                          flexDirection: 'column',
                          gap: '8px',
                        }}
                      >
                        <div style={{ fontSize: '12px', fontWeight: 600, color: '#0B1C30' }}>
                          Tạo nhanh chương mới cho môn{' '}
                          <strong>{selectedTargetSubject?.name || ''}</strong>
                        </div>
                        <div
                          style={{
                            display: 'grid',
                            gridTemplateColumns: '1fr auto auto',
                            gap: '8px',
                            alignItems: 'center',
                          }}
                        >
                          <input
                            type="text"
                            className="asm-input"
                            placeholder="Tên chương / thư mục mới (VD: Đề kiểm tra giữa kỳ)"
                            value={newChapterName}
                            onChange={(e) => setNewChapterName(e.target.value)}
                          />
                          <button
                            type="button"
                            className="asm-btn-submit"
                            style={{ padding: '8px 12px', fontSize: '12.5px' }}
                            disabled={isCreatingChapter}
                            onClick={handleQuickCreateChapter}
                          >
                            {isCreatingChapter ? 'Đang tạo...' : 'Lưu chương'}
                          </button>
                          <button
                            type="button"
                            className="asm-btn-cancel"
                            style={{ padding: '8px 10px', fontSize: '12.5px' }}
                            onClick={() => setIsAddingChapter(false)}
                          >
                            Hủy
                          </button>
                        </div>
                      </div>
                    )}
                  </div>

                  {/* Thời lượng, Điểm đạt, Trạng thái */}
                  <div
                    style={{
                      display: 'grid',
                      gridTemplateColumns: 'repeat(3, 1fr)',
                      gap: '12px',
                    }}
                  >
                    <div className="asm-form-group">
                      <label className="asm-label">
                        Thời gian làm bài <span className="required">*</span>
                      </label>
                      <select
                        className="asm-select"
                        value={duration}
                        onChange={(e) => setDuration(Number(e.target.value))}
                      >
                        <option value={15}>15 phút</option>
                        <option value={30}>30 phút</option>
                        <option value={45}>45 phút</option>
                        <option value={60}>60 phút</option>
                        <option value={90}>90 phút</option>
                        <option value={120}>120 phút</option>
                      </select>
                    </div>

                    <div className="asm-form-group">
                      <label className="asm-label">Điểm đạt (thang 10)</label>
                      <input
                        type="number"
                        className="asm-input"
                        min={0}
                        max={10}
                        step={0.5}
                        value={passScore}
                        onChange={(e) => setPassScore(e.target.value)}
                        onBlur={() => {
                          if (passScore === '' || Number.isNaN(Number(passScore))) {
                            setPassScore(5);
                            return;
                          }
                          setPassScore(Math.min(10, Math.max(0, Number(passScore))));
                        }}
                      />
                    </div>

                    <div className="asm-form-group">
                      <label className="asm-label">Trạng thái sau khi trộn</label>
                      <select
                        className="asm-select"
                        value={examStatus}
                        onChange={(e) => setExamStatus(e.target.value)}
                      >
                        <option value="draft">Lưu bản nháp</option>
                        <option value="published">Xuất bản ngay</option>
                      </select>
                    </div>
                  </div>
                </div>
              </div>

              {/* SECTION 2: Ma trận câu hỏi theo Chương × Mức độ thật */}
              <div className="asm-matrix-section">
                <div className="asm-matrix-header">
                  <div className="asm-matrix-title-group">
                    <div className="asm-matrix-green-icon">
                      <IconShuffle width={18} height={18} color="#069669" />
                    </div>
                    <div className="asm-matrix-title-col">
                      <div className="asm-matrix-title-row">
                        <h3 className="asm-matrix-heading">
                          2. Ma trận rút câu hỏi (Chương × Mức độ)
                        </h3>
                        <span className="asm-matrix-badge">TỰ ĐỘNG XÁO TRỘN</span>
                      </div>
                      <p className="asm-matrix-desc">
                        Chọn số câu hỏi theo từng chương và độ khó thực tế đang có trong ngân hàng của bạn
                      </p>
                    </div>
                  </div>
                </div>

                <div className="asm-sub-block">
                  <div className="asm-sub-header">
                    <div className="asm-sub-title-wrap">
                      <IconFolder width={16} height={16} color="#0051D5" />
                      <h4 className="asm-sub-title">Phân bổ số câu theo từng Chương</h4>
                    </div>

                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <button
                        type="button"
                        onClick={handleSelectMaxAll}
                        disabled={isLoadingStats || matrixRows.length === 0}
                        style={{
                          padding: '4px 10px',
                          fontSize: '12px',
                          fontWeight: 600,
                          color: '#0051D5',
                          background: '#EFF4FF',
                          border: '1px solid #D3E4FE',
                          borderRadius: '6px',
                          cursor: 'pointer',
                        }}
                      >
                        Chọn tối đa
                      </button>
                      <button
                        type="button"
                        onClick={handleClearAllCounts}
                        disabled={isLoadingStats || matrixRows.length === 0}
                        style={{
                          padding: '4px 10px',
                          fontSize: '12px',
                          fontWeight: 600,
                          color: '#475569',
                          background: '#F1F5F9',
                          border: '1px solid #E2E8F0',
                          borderRadius: '6px',
                          cursor: 'pointer',
                        }}
                      >
                        Đặt lại 0
                      </button>
                    </div>
                  </div>

                  {isLoadingStats ? (
                    <div
                      style={{
                        padding: '24px',
                        textAlign: 'center',
                        color: '#64748B',
                        fontSize: '13.5px',
                      }}
                    >
                      Đang kiểm tra số lượng câu hỏi khả dụng theo từng chương...
                    </div>
                  ) : matrixRows.length === 0 ? (
                    <div
                      style={{
                        padding: '24px',
                        textAlign: 'center',
                        color: '#64748B',
                        fontSize: '13.5px',
                      }}
                    >
                      Môn học này chưa có chương hoặc câu hỏi khả dụng để trộn đề.
                    </div>
                  ) : (
                    <div className="asm-chapters-list">
                      {matrixRows.map((row) => {
                        const cfg = rowConfigs[row.key] || {
                          selected: false,
                          easy: 0,
                          medium: 0,
                          hard: 0,
                        };
                        const err = rowErrors[row.key];
                        const rowSelectedTotal = cfg.selected
                          ? (Number(cfg.easy) || 0) +
                            (Number(cfg.medium) || 0) +
                            (Number(cfg.hard) || 0)
                          : 0;

                        return (
                          <div key={row.key} className="asm-chapter-item-container">
                            <div
                              className={`asm-chapter-card ${cfg.selected ? 'selected' : ''} ${err ? 'has-error' : ''}`}
                              style={{ flexWrap: 'wrap', gap: '12px' }}
                            >
                              <div className="asm-chap-left" style={{ flex: '1 1 240px' }}>
                                <input
                                  type="checkbox"
                                  className="asm-checkbox"
                                  checked={cfg.selected}
                                  disabled={row.total === 0}
                                  onChange={() => handleToggleRow(row.key)}
                                />
                                <div className="asm-chap-info">
                                  <span className="asm-chap-name" title={row.title}>
                                    {row.title}
                                  </span>
                                  <span className="asm-chap-avail">
                                    Có sẵn: {row.total} câu (Dễ: {row.easy} • TB: {row.medium} • Khó:{' '}
                                    {row.hard})
                                  </span>
                                </div>
                              </div>

                              <div
                                style={{
                                  display: 'flex',
                                  alignItems: 'center',
                                  gap: '10px',
                                  flexWrap: 'wrap',
                                }}
                              >
                                {DIFFICULTIES.map((d) => (
                                  <div
                                    key={d.key}
                                    style={{ display: 'flex', alignItems: 'center', gap: '4px' }}
                                  >
                                    <span
                                      style={{
                                        fontSize: '12px',
                                        color: '#475569',
                                        fontWeight: 600,
                                      }}
                                    >
                                      {d.label}:
                                    </span>
                                    <input
                                      type="number"
                                      className="asm-chap-input"
                                      style={{ width: '54px', padding: '4px 6px' }}
                                      min={0}
                                      max={row[d.key]}
                                      disabled={!cfg.selected || row[d.key] === 0}
                                      value={cfg[d.key]}
                                      onChange={(e) =>
                                        handleCellChange(row.key, d.key, e.target.value)
                                      }
                                      onBlur={() => handleCellBlur(row.key, d.key)}
                                    />
                                  </div>
                                ))}
                                <span
                                  style={{
                                    fontSize: '12px',
                                    fontWeight: 700,
                                    color: '#0051D5',
                                    minWidth: '48px',
                                    textAlign: 'right',
                                  }}
                                >
                                  = {rowSelectedTotal} câu
                                </span>
                              </div>
                            </div>

                            {err && (
                              <div className="asm-warning-text">
                                <IconAlertTriangle width={13} height={13} color="#BA1A1A" />
                                <span>{err}</span>
                              </div>
                            )}
                          </div>
                        );
                      })}
                    </div>
                  )}
                </div>

                {/* Tổng hợp phân bổ 3 mức độ thật */}
                <div className="asm-sub-block">
                  <div className="asm-sub-header">
                    <div className="asm-sub-title-wrap">
                      <IconSliders width={15} height={15} color="#0051D5" />
                      <h4 className="asm-sub-title">Tổng hợp mức độ của đề thi</h4>
                    </div>
                    <div className="asm-sub-counter">
                      <span className="asm-sub-counter-label">TỔNG CỘNG:</span>
                      <span className="asm-sub-counter-badge">{summaryStats.total} CÂU</span>
                    </div>
                  </div>

                  <div
                    className="asm-bloom-grid"
                    style={{ gridTemplateColumns: 'repeat(3, 1fr)' }}
                  >
                    {[
                      {
                        label: 'Dễ (Nhận biết)',
                        count: summaryStats.easy,
                        pct: summaryStats.easyPct,
                        cls: 'level-nhan-biet',
                      },
                      {
                        label: 'Trung bình (Thông hiểu)',
                        count: summaryStats.medium,
                        pct: summaryStats.mediumPct,
                        cls: 'level-thong-hieu',
                      },
                      {
                        label: 'Khó (Vận dụng)',
                        count: summaryStats.hard,
                        pct: summaryStats.hardPct,
                        cls: 'level-vd-cao',
                      },
                    ].map((item) => (
                      <div key={item.label} className={`asm-bloom-card ${item.cls}`}>
                        <div className="asm-bloom-header">
                          <span className="asm-bloom-name">{item.label}</span>
                          <span className="asm-bloom-badge">{item.pct}%</span>
                        </div>
                        <div className="asm-bloom-body">
                          <strong style={{ fontSize: '20px', color: '#0B1C30' }}>
                            {item.count}
                          </strong>
                          <span className="asm-chap-unit">câu</span>
                        </div>
                        <div className="asm-bloom-bar-container">
                          <div
                            className="asm-bloom-bar"
                            style={{ width: `${Math.min(100, item.pct)}%` }}
                          />
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </>
          )}
        </div>

        {/* Modal Footer */}
        {!isSuccess && (
          <div className="asm-footer">
            <div className="asm-footer-stat">
              <span>Lưu vào:</span>
              <strong>
                {destinationSummary} ({summaryStats.total} câu)
              </strong>
            </div>

            <div className="asm-footer-actions">
              <button type="button" className="asm-btn-cancel" onClick={onClose}>
                Hủy bỏ
              </button>
              <button
                type="button"
                className="asm-btn-submit"
                disabled={
                  isSubmitting ||
                  isLoadingStats ||
                  hasAnyError ||
                  summaryStats.total === 0 ||
                  !targetSubjectId
                }
                onClick={handleProceedShuffle}
              >
                <IconShuffle width={15} height={15} color="#FFFFFF" />
                <span>{isSubmitting ? 'Đang trộn đề...' : 'Tiến hành trộn đề & Lưu'}</span>
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
