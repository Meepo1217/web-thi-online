import { useEffect, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router-dom';
import './admin-exams.css';
import AdminExamInfo from './AdminExamInfo';
import AdminExamDetail from './AdminExamDetail';
import AdminExamCreateBasic from './AdminExamCreateBasic';
import AdminExamCreatePreview from './AdminExamCreatePreview';
import AdminExamCreateSettings from './AdminExamCreateSettings';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { examService } from '../../../services/adminExamService';
import { subjectService } from '../../../services/adminSubjectService';

const createInitialDraft = (exam = null) => {
  const defaultDate = new Date();
  const defaultDateValue = [
    defaultDate.getFullYear(),
    String(defaultDate.getMonth() + 1).padStart(2, '0'),
    String(defaultDate.getDate()).padStart(2, '0'),
  ].join('-');
  const parseDate = (dateValue) => {
    const datePart = dateValue?.split(' ')[1];
    if (!datePart) {
      return defaultDateValue;
    }

    const [day, month, year] = datePart.split('/');
    return `${year}-${month}-${day}`;
  };
  const parseTime = (dateValue, fallback) => dateValue?.split(' ')[0] || fallback;

  return {
    name: exam?.name || '',
    code: exam?.code || `EXAM-${Date.now().toString(36).toUpperCase()}`,
    subject: exam?.subject || '',
    description: exam?.description || '',
    duration: exam?.duration || 90,
    questionCount: exam?.questions || 1,
    status: exam?.status || 'upcoming',
    privacy: exam?.privacy || 'private',
    passwordEnabled: exam?.passwordEnabled ?? false,
    password: exam?.password || '',
    settings: {
      startDate: exam?.settings?.startDate || parseDate(exam?.startDate),
      startTime: exam?.settings?.startTime || parseTime(exam?.startDate, '08:00'),
      endDate: exam?.settings?.endDate || parseDate(exam?.endDate),
      endTime: exam?.settings?.endTime || parseTime(exam?.endDate, '17:00'),
      maxAttempts: exam?.settings?.maxAttempts || 1,
      allowRetake: exam?.settings?.allowRetake ?? true,
      autoSubmit: exam?.settings?.autoSubmit ?? true,
      randomizeQuestions: exam?.settings?.randomizeQuestions ?? false,
      randomizeAnswers: exam?.settings?.randomizeAnswers ?? true,
      blockCopyPaste: exam?.settings?.blockCopyPaste ?? true,
      requireFullscreen: exam?.settings?.requireFullscreen ?? false,
      detectTabSwitch: exam?.settings?.detectTabSwitch ?? true,
      cameraMonitoring: exam?.settings?.cameraMonitoring ?? false,
      disableContextMenu: exam?.settings?.disableContextMenu ?? true,
      maxViolations: exam?.settings?.maxViolations || 3,
      scoreVisibility: exam?.settings?.scoreVisibility || 'after-close',
      allowReview: exam?.settings?.allowReview ?? true,
      showCorrectAnswers: exam?.settings?.showCorrectAnswers ?? true,
      showExplanations: exam?.settings?.showExplanations ?? true,
      matrixEnabled: exam?.settings?.matrixEnabled ?? true,
      selectedChapters: exam?.settings?.selectedChapters || [1, 0, 0, 0],
      difficultyMatrix: exam?.settings?.difficultyMatrix || [1, 0, 0, 0],
    },
    questionItems: Array.isArray(exam?.questionItems) ? exam.questionItems : [],
  };
};

export default function AdminExamManagement() {
  const location = useLocation();
  const navigate = useNavigate();
  const { examId: routeExamId } = useParams();
  const [exams, setExams] = useState([]);
  const [subjects, setSubjects] = useState([]);
  const [subjectsError, setSubjectsError] = useState('');
  const [isSubjectsLoading, setIsSubjectsLoading] = useState(true);
  const [isLoading, setIsLoading] = useState(true);
  const [listError, setListError] = useState('');
  const [pagination, setPagination] = useState({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
  });
  const [kpiData, setKpiData] = useState({ total: 0, attempts: 0, active: 0, locked: 0 });
  const [searchTerm, setSearchTerm] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  const [subjectFilter, setSubjectFilter] = useState('all');
  const [perPage, setPerPage] = useState('10');
  const [currentPage, setCurrentPage] = useState(1);
  const [refreshKey, setRefreshKey] = useState(0);
  const [isSaving, setIsSaving] = useState(false);
  const [toastMessage, setToastMessage] = useState(null);
  const [editingExam, setEditingExam] = useState(null);
  const [activeExam, setActiveExam] = useState(null);
  const [screen, setScreen] = useState('list');
  const [creationStep, setCreationStep] = useState(1);
  const [examDraft, setExamDraft] = useState(() => createInitialDraft());

  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => setToastMessage(null), 3000);
  };

  useEffect(() => {
    const controller = new AbortController();
    const timeoutId = window.setTimeout(async () => {
      setIsLoading(true);
      setListError('');

      try {
        const result = await examService.getExams({
          search: searchTerm.trim() || undefined,
          status: statusFilter,
          subject: subjectFilter === 'all' ? undefined : subjectFilter,
          page: currentPage,
          per_page: Number(perPage),
        }, controller.signal);

        if (controller.signal.aborted) {
          return;
        }

        setExams(result.exams);
        setPagination(result.meta);
        setKpiData(result.kpi);

        if (currentPage > result.meta.last_page) {
          setCurrentPage(Math.max(1, result.meta.last_page));
        }
      } catch (error) {
        if (!controller.signal.aborted) {
          setExams([]);
          setKpiData({ total: 0, attempts: 0, active: 0, locked: 0 });
          setListError(extractApiErrorMessage(error, 'Không thể tải danh sách đề thi.'));
        }
      } finally {
        if (!controller.signal.aborted) {
          setIsLoading(false);
        }
      }
    }, 250);

    return () => {
      window.clearTimeout(timeoutId);
      controller.abort();
    };
  }, [currentPage, perPage, refreshKey, searchTerm, statusFilter, subjectFilter]);

  useEffect(() => {
    let isMounted = true;

    subjectService.getSubjects({ per_page: 100, sort: 'name-asc' })
      .then(({ subjects: loadedSubjects }) => {
        if (isMounted) {
          setSubjects(loadedSubjects);
        }
      })
      .catch((error) => {
        if (isMounted) {
          setSubjectsError(extractApiErrorMessage(error, 'Không thể tải danh sách môn học.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setIsSubjectsLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  useEffect(() => {
    const params = new URLSearchParams(location.search);
    const targetExamId = routeExamId || params.get('examId');
    const action = params.get('action');

    if (targetExamId) {
      let isMounted = true;
      examService.getExam(targetExamId)
        .then((fullExam) => {
          if (!isMounted) {
            return;
          }
          if (action === 'edit') {
            setEditingExam(fullExam);
            setExamDraft(createInitialDraft(fullExam));
            setCreationStep(1);
            setScreen('create');
          } else {
            setActiveExam(fullExam);
            setScreen('info');
          }
          if (!routeExamId) {
            navigate('/admin/exams', { replace: true });
          }
        })
        .catch((error) => {
          if (isMounted) {
            showToast(extractApiErrorMessage(error, 'Không thể tải thông tin đề thi.'));
          }
        });

      return () => {
        isMounted = false;
      };
    }

    if (action === 'create') {
      setEditingExam(null);
      setExamDraft(createInitialDraft());
      setCreationStep(1);
      setScreen('create');
      navigate('/admin/exams', { replace: true });
    }
  }, [location.search, navigate, routeExamId]);

  // Khóa / Mở khóa đề thi
  const handleToggleLock = async (exam) => {
    const nextStatus = exam.status === 'locked' ? 'active' : 'locked';

    try {
      const updatedExam = await examService.updateStatus(exam.id, nextStatus);
      setExams((previousExams) => previousExams.map((item) => (
        item.id === updatedExam.id ? updatedExam : item
      )));
      setActiveExam((active) => (active?.id === updatedExam.id ? updatedExam : active));
      setRefreshKey((key) => key + 1);
      showToast(nextStatus === 'locked'
        ? `Đã khóa đề thi: ${exam.name}`
        : `Đã mở khóa đề thi: ${exam.name}`);
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể cập nhật trạng thái đề thi.'));
    }
  };

  // Xóa đề thi
  const handleDeleteExam = async (id, name) => {
    if (window.confirm(`Bạn có chắc muốn xóa đề thi "${name}"? Thao tác này không thể hoàn tác.`)) {
      try {
        await examService.deleteExam(id);
        setActiveExam(null);
        setScreen('list');
        setCurrentPage(1);
        setRefreshKey((key) => key + 1);
        showToast(`Đã xóa đề thi "${name}" thành công.`);
      } catch (error) {
        showToast(extractApiErrorMessage(error, 'Không thể xóa đề thi.'));
      }
    }
  };

  // Bắt đầu luồng tạo đề thi nhiều bước
  const handleOpenCreateModal = () => {
    setEditingExam(null);
    const draft = createInitialDraft();
    if (subjects.length > 0 && !subjects.some((subject) => subject.name === draft.subject)) {
      draft.subject = subjects[0].name;
    }
    setExamDraft(draft);
    setCreationStep(1);
    setScreen('create');
  };

  // Mở đề thi trong trình tạo để chỉnh sửa
  const handleOpenEditModal = async (exam) => {
    try {
      const fullExam = await examService.getExam(exam.id);
      setEditingExam(fullExam);
      setExamDraft(createInitialDraft(fullExam));
      setCreationStep(1);
      setScreen('create');
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể tải thông tin đề thi.'));
    }
  };

  const handleSaveDraft = async () => {
    if (!examDraft.name.trim()) {
      setCreationStep(1);
      showToast('Vui lòng nhập tên đề thi trước khi tạo.');
      return;
    }

    const expectedQuestionCount = Number(examDraft.questionCount);
    const questionItems = Array.isArray(examDraft.questionItems) ? examDraft.questionItems : [];
    const hasIncompleteQuestions = questionItems.length !== expectedQuestionCount
      || questionItems.some((question) => (
        !question.stem?.trim()
        || !Array.isArray(question.options)
        || question.options.length !== 4
        || question.options.some((option) => !option?.trim())
        || !Number.isInteger(question.answerIndex)
      ));

    if (hasIncompleteQuestions) {
      setCreationStep(2);
      showToast(`Vui lòng hoàn thiện đủ ${expectedQuestionCount} câu hỏi và các đáp án trước khi lưu.`);
      return;
    }

    const payload = {
      ...examDraft,
      questionCount: expectedQuestionCount,
      duration: Number(examDraft.duration),
      questionItems,
    };

    setIsSaving(true);
    try {
      const savedExam = editingExam
        ? await examService.updateExam(editingExam.id, payload)
        : await examService.createExam(payload);

      setScreen('list');
      setEditingExam(null);
      setCurrentPage(1);
      setRefreshKey((key) => key + 1);
      showToast(editingExam
        ? `Đã cập nhật đề thi ${savedExam.code}.`
        : `Đã tạo đề thi "${savedExam.name}" thành công.`);
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể lưu đề thi.'));
    } finally {
      setIsSaving(false);
    }
  };

  const handleOpenExamInfo = async (exam) => {
    try {
      const fullExam = await examService.getExam(exam.id);
      setActiveExam(fullExam);
      setScreen('info');
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể tải thông tin đề thi.'));
    }
  };

  if (screen === 'info' && activeExam) {
    return (
      <AdminExamInfo
        exam={activeExam}
        onBack={() => {
          setScreen('list');
          if (routeExamId) {
            navigate('/admin/exams');
          }
        }}
        onViewExam={() => setScreen('detail')}
        onEditExam={() => handleOpenEditModal(activeExam)}
        onDelete={() => handleDeleteExam(activeExam.id, activeExam.name)}
      />
    );
  }

  if (screen === 'detail' && activeExam) {
    return (
      <AdminExamDetail
        exam={activeExam}
        onBack={() => setScreen('info')}
        onEditExam={() => handleOpenEditModal(activeExam)}
        onDelete={() => handleDeleteExam(activeExam.id, activeExam.name)}
      />
    );
  }

  if (screen === 'create') {
    const sharedProps = {
      draft: examDraft,
      subjects,
      subjectsError,
      isSubjectsLoading,
      isSaving,
      onChange: setExamDraft,
      onStepChange: setCreationStep,
      onCancel: () => {
        setScreen('list');
        setEditingExam(null);
      },
      isEditing: Boolean(editingExam),
    };

    if (creationStep === 1) {
      return <AdminExamCreateBasic {...sharedProps} onNext={() => setCreationStep(2)} />;
    }

    if (creationStep === 2) {
      return (
        <AdminExamCreatePreview
          {...sharedProps}
          onPrevious={() => setCreationStep(1)}
          onNext={() => setCreationStep(3)}
        />
      );
    }

    return (
      <AdminExamCreateSettings
        {...sharedProps}
        onPrevious={() => setCreationStep(2)}
        onSave={handleSaveDraft}
      />
    );
  }

  const handleResetFilters = () => {
    setSearchTerm('');
    setStatusFilter('all');
    setSubjectFilter('all');
    setCurrentPage(1);
    showToast('Đã đặt lại tất cả bộ lọc tìm kiếm.');
  };

  return (
    <div className="admin-exams-container">
      {/* Toast Notification */}
      {toastMessage && (
        <div
          style={{
            position: 'fixed',
            bottom: '24px',
            right: '24px',
            background: '#0B1C30',
            color: '#FFFFFF',
            padding: '12px 20px',
            borderRadius: '8px',
            boxShadow: '0 8px 24px rgba(0,0,0,0.18)',
            zIndex: 9999,
            fontSize: '13.5px',
            fontWeight: 500,
          }}
        >
          {toastMessage}
        </div>
      )}

      {/* 1. Header Trang & Breadcrumb */}
      <div className="exams-page-header">
        <div className="exams-page-header__left">
          <h1 className="exams-page-header__title">Quản lý đề thi</h1>
          <p className="exams-page-header__subtitle">
            Quản trị danh sách đề thi trực tuyến, giám sát ca thi và thống kê lượt thí sinh tham gia.
          </p>
        </div>

        <div className="exams-page-header__actions">
          {/* Nút Xuất Excel */}
          <button
            type="button"
            className="btn-export-excel"
            onClick={() => showToast('Đang tạo và tải xuống file Excel danh sách đề thi...')}
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
              <polyline points="14 2 14 8 20 8" />
              <line x1="8" y1="13" x2="16" y2="13" />
              <line x1="8" y1="17" x2="16" y2="17" />
              <polyline points="10 9 9 9 8 9" />
            </svg>
            <span>Xuất Excel</span>
          </button>

          {/* Nút Tạo đề thi mới */}
          <button
            type="button"
            className="btn-create-exam"
            onClick={handleOpenCreateModal}
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tạo đề thi mới</span>
          </button>
        </div>
      </div>

      {/* 2. Khung thống kê nhanh (KPI cards) */}
      <div className="exams-kpi-row">
        {/* Card 1: Tổng số đề thi */}
        <div className="exams-kpi-card">
          <div className="exams-kpi-card__top">
            <span className="exams-kpi-card__label">TỔNG SỐ ĐỀ THI</span>
            <div className="exams-kpi-card__icon-box total-exams">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                <polyline points="14 2 14 8 20 8" />
                <line x1="9" y1="15" x2="15" y2="15" />
              </svg>
            </div>
          </div>
          <div className="exams-kpi-card__bottom">
            <span className="exams-kpi-card__number">{Number(kpiData.total || 0).toLocaleString('vi-VN')}</span>
            <span className="exams-kpi-card__unit">đề thi</span>
          </div>
        </div>

        {/* Card 2: Tổng số lượt thi */}
        <div className="exams-kpi-card">
          <div className="exams-kpi-card__top">
            <span className="exams-kpi-card__label">TỔNG SỐ LƯỢT THI</span>
            <div className="exams-kpi-card__icon-box total-attempts">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <polyline points="20 6 9 17 4 12" />
              </svg>
            </div>
          </div>
          <div className="exams-kpi-card__bottom">
            <span className="exams-kpi-card__number">{Number(kpiData.attempts || 0).toLocaleString('vi-VN')}</span>
            <span className="exams-kpi-card__unit">lượt</span>
          </div>
        </div>

        {/* Card 3: Đang diễn ra */}
        <div className="exams-kpi-card">
          <div className="exams-kpi-card__top">
            <span className="exams-kpi-card__label">ĐANG DIỄN RA</span>
            <div className="exams-kpi-card__icon-box active-exams">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
              </svg>
            </div>
          </div>
          <div className="exams-kpi-card__bottom">
            <span className="exams-kpi-card__number active-color">{kpiData.active}</span>
            <span className="exams-kpi-card__unit">kỳ thi</span>
          </div>
        </div>

        {/* Card 4: Đề bị khóa */}
        <div className="exams-kpi-card">
          <div className="exams-kpi-card__top">
            <span className="exams-kpi-card__label">ĐỀ BỊ KHÓA</span>
            <div className="exams-kpi-card__icon-box locked-exams">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
              </svg>
            </div>
          </div>
          <div className="exams-kpi-card__bottom">
            <span className="exams-kpi-card__number locked-color">{kpiData.locked}</span>
            <span className="exams-kpi-card__unit">đề thi</span>
          </div>
        </div>
      </div>

      {/* 3. Thanh công cụ tìm kiếm và lọc */}
      <div className="exams-toolbar">
        {/* Tìm kiếm chính */}
        <div className="exams-toolbar__search-wrap">
          <div className="exams-toolbar__search-box">
            <span className="exams-toolbar__search-icon">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="11" cy="11" r="8" />
                <line x1="21" y1="21" x2="16.65" y2="16.65" />
              </svg>
            </span>
            <input
              type="text"
              className="exams-toolbar__search-input"
              placeholder="Tìm kiếm theo tên đề thi, mã đề, môn học..."
              value={searchTerm}
              onChange={(e) => {
                setSearchTerm(e.target.value);
                setCurrentPage(1);
              }}
            />
          </div>

          <button
            type="button"
            className="btn-search-submit"
            onClick={() => setCurrentPage(1)}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <span>Tìm kiếm</span>
          </button>
        </div>

        {/* Cụm bộ lọc dropdowns */}
        <div className="exams-toolbar__filters">
          {/* Bộ lọc trạng thái */}
          <select
            className="exams-select-box"
            value={statusFilter}
            onChange={(e) => {
              setStatusFilter(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="all">Tất cả trạng thái</option>
            <option value="active">Đang diễn ra</option>
            <option value="upcoming">Sắp tới</option>
            <option value="locked">Bị khóa</option>
          </select>

          {/* Bộ lọc môn học */}
          <select
            className="exams-select-box"
            value={subjectFilter}
            onChange={(e) => {
              setSubjectFilter(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="all">Tất cả môn học</option>
            {subjects.map((subject) => (
              <option key={subject.id} value={subject.name}>{subject.name}</option>
            ))}
          </select>

          {/* Nút đặt lại */}
          <button
            type="button"
            className="btn-filter-reset"
            onClick={handleResetFilters}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
              <polyline points="1 4 1 10 7 10" />
              <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10" />
            </svg>
            <span>Đặt lại</span>
          </button>
          {subjectsError && <span role="alert">{subjectsError}</span>}
        </div>
      </div>

      {/* 4. Bảng danh sách đề thi */}
      <div className="exams-table-card">
        <div className="exams-table-wrap">
          <table className="exams-table">
            <thead>
              <tr>
                <th style={{ width: '280px' }}>TÊN ĐỀ THI / KỲ THI</th>
                <th style={{ width: '96px' }}>SỐ CÂU</th>
                <th style={{ width: '134px' }}>THỜI LƯỢNG</th>
                <th style={{ width: '95px' }}>LƯỢT THI</th>
                <th style={{ width: '152px' }}>THỜI GIAN THI</th>
                <th style={{ width: '152px' }} className="right">THAO TÁC</th>
              </tr>
            </thead>
            <tbody>
              {isLoading ? (
                <tr>
                  <td colSpan="6" style={{ textAlign: 'center', padding: '40px', color: '#64748B' }}>
                    Đang tải danh sách đề thi...
                  </td>
                </tr>
              ) : listError ? (
                <tr>
                  <td colSpan="6" role="alert" style={{ textAlign: 'center', padding: '40px', color: '#B91C1C' }}>
                    {listError}
                  </td>
                </tr>
              ) : exams.length === 0 ? (
                <tr>
                  <td colSpan="6" style={{ textAlign: 'center', padding: '40px', color: '#64748B' }}>
                    Không tìm thấy đề thi nào khớp với điều kiện tìm kiếm.
                  </td>
                </tr>
              ) : (
                exams.map((exam) => {
                  const isLocked = exam.status === 'locked';

                  return (
                    <tr
                      key={exam.id}
                      className={isLocked ? 'row-locked' : ''}
                    >
                      {/* Tên đề thi */}
                      <td>
                        <div className="exam-title-cell">
                          <button
                            type="button"
                            className="exam-title-text exam-title-trigger"
                            onClick={() => handleOpenExamInfo(exam)}
                          >
                            {exam.name}
                          </button>
                        </div>
                      </td>

                      {/* Số câu */}
                      <td>
                        <span className="exam-questions-pill">
                          {exam.questions} câu
                        </span>
                      </td>

                      {/* Thời lượng */}
                      <td>
                        <div className="exam-duration-cell">
                          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                          </svg>
                          <span className="exam-duration-text">{exam.duration} phút</span>
                        </div>
                      </td>

                      {/* Lượt thi */}
                      <td>
                        <div className="exam-attempts-cell">
                          <span className="exam-attempts-number">
                            {Number(exam.attempts || 0).toLocaleString('vi-VN')}
                          </span>
                          <span className="exam-attempts-unit"></span>
                        </div>
                      </td>

                      {/* Thời gian thi */}
                      <td>
                        <div className="exam-time-cell">
                          <span className="exam-time-start">BĐ: {exam.startDate || '—'}</span>
                          <span className="exam-time-end">KT: {exam.endDate || '—'}</span>
                        </div>
                      </td>

                      {/* Thao tác */}
                      <td className="right">
                        <div className="exam-actions-group">
                          <button
                            type="button"
                            className="btn-exam-action view-btn"
                            title="Xem thông tin đề thi"
                            onClick={() => handleOpenExamInfo(exam)}
                          >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                              <circle cx="12" cy="12" r="3" />
                            </svg>
                          </button>
                          {/* Nút Khóa / Mở đề */}
                          <button
                            type="button"
                            className="btn-exam-action status-btn"
                            title={isLocked ? 'Mở khóa đề thi' : 'Tạm dừng / Khóa đề'}
                            onClick={() => handleToggleLock(exam)}
                          >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              {isLocked ? (
                                <>
                                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                  <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </>
                              ) : (
                                <>
                                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                  <path d="M7 11V7a5 5 0 0 1 9.9-1" />
                                </>
                              )}
                            </svg>
                          </button>

                          {/* Nút Chỉnh sửa */}
                          <button
                            type="button"
                            className="btn-exam-action edit-btn"
                            title="Chỉnh sửa thông số đề thi"
                            onClick={() => handleOpenEditModal(exam)}
                          >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                          </button>

                          {/* Nút Xóa */}
                          <button
                            type="button"
                            className="btn-exam-action delete-btn"
                            title="Xóa đề thi"
                            onClick={() => handleDeleteExam(exam.id, exam.name)}
                          >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <polyline points="3 6 5 6 21 6" />
                              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            </svg>
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>

        {/* 5. Phân trang chuẩn */}
        <div className="exams-pagination">
          <div className="exams-pagination__left">
            <span className="exams-pagination__info">
              Hiển thị {pagination.total === 0 ? 0 : (pagination.current_page - 1) * pagination.per_page + 1}
              {' - '}
              {Math.min(pagination.current_page * pagination.per_page, pagination.total)}
              {' trên tổng số '}
              {pagination.total.toLocaleString('vi-VN')} đề thi
            </span>

            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <span style={{ fontSize: '11px', fontWeight: 600, color: '#45464D' }}>Số mục:</span>
              <select
                className="exams-pagination__select"
                value={perPage}
                onChange={(e) => {
                  setPerPage(e.target.value);
                  setCurrentPage(1);
                }}
              >
                <option value="10">10 / trang</option>
                <option value="20">20 / trang</option>
                <option value="50">50 / trang</option>
              </select>
            </div>
          </div>

          <div className="exams-pagination__right">
            <button
              type="button"
              className="exams-page-nav-btn"
              disabled={currentPage === 1 || isLoading}
              onClick={() => setCurrentPage((p) => Math.max(1, p - 1))}
            >
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <polyline points="15 18 9 12 15 6" />
              </svg>
              <span>Trước</span>
            </button>

            {pagination.current_page > 2 && (
              <>
                <button type="button" className="exams-page-btn" onClick={() => setCurrentPage(1)}>1</button>
                {pagination.current_page > 3 && <span style={{ padding: '0 4px', color: '#64748B' }}>...</span>}
              </>
            )}
            {Array.from({
              length: Math.min(3, pagination.last_page),
            }, (_, index) => {
              const firstPage = Math.max(1, Math.min(
                pagination.current_page - 1,
                pagination.last_page - 2,
              ));
              const page = firstPage + index;

              return (
                <button
                  type="button"
                  key={page}
                  className={`exams-page-btn ${currentPage === page ? 'active' : ''}`}
                  disabled={isLoading}
                  onClick={() => setCurrentPage(page)}
                >
                  {page}
                </button>
              );
            })}
            {pagination.current_page < pagination.last_page - 1 && (
              <>
                {pagination.current_page < pagination.last_page - 2 && (
                  <span style={{ padding: '0 4px', color: '#64748B' }}>...</span>
                )}
                <button
                  type="button"
                  className="exams-page-btn"
                  disabled={isLoading}
                  onClick={() => setCurrentPage(pagination.last_page)}
                >
                  {pagination.last_page}
                </button>
              </>
            )}

            <button
              type="button"
              className="exams-page-nav-btn"
              disabled={currentPage >= pagination.last_page || isLoading}
              onClick={() => setCurrentPage((p) => p + 1)}
            >
              <span>Sau</span>
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
                <polyline points="9 18 15 12 9 6" />
              </svg>
            </button>
          </div>
        </div>
      </div>


    </div>
  );
}

