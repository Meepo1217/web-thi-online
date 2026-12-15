import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import AdminSubjectEditModal from '../../../components/admin/AdminSubjectEditModal';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { subjectService } from '../../../services/adminSubjectService';
import { userService } from '../../../services/userService';
import './admin-subjects.css';

export default function AdminSubjectManagement() {
  const navigate = useNavigate();
  const [subjects, setSubjects] = useState([]);
  const [subjectsLoading, setSubjectsLoading] = useState(true);
  const [subjectsError, setSubjectsError] = useState('');
  const [refreshVersion, setRefreshVersion] = useState(0);
  const [paginationMeta, setPaginationMeta] = useState({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
  });
  const [kpiData, setKpiData] = useState({ total: 0, owners: 0 });
  const [searchTerm, setSearchTerm] = useState('');
  const [sortBy, setSortBy] = useState('latest');
  const [selectedIds, setSelectedIds] = useState([]);
  const [toastMessage, setToastMessage] = useState('');
  const [owners, setOwners] = useState([]);
  const [ownersLoading, setOwnersLoading] = useState(true);
  const [ownersError, setOwnersError] = useState('');

  // Phân trang
  const [currentPage, setCurrentPage] = useState(1);
  const [rowsPerPage, setRowsPerPage] = useState(10);

  // Modal tạo / chỉnh sửa môn học
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editingSubject, setEditingSubject] = useState(null);
  const [formData, setFormData] = useState({
    code: '',
    name: '',
    created_by: '',
    description: '',
  });
  const [formError, setFormError] = useState('');
  const [isSaving, setIsSaving] = useState(false);

  useEffect(() => {
    let isMounted = true;
    const params = {
      page: currentPage,
      per_page: rowsPerPage,
      sort: sortBy,
    };
    if (searchTerm.trim()) {
      params.search = searchTerm.trim();
    }

    subjectService.getSubjects(params)
      .then(({ subjects: loadedSubjects, meta, kpi }) => {
        if (isMounted) {
          setSubjects(loadedSubjects);
          setPaginationMeta(meta);
          setKpiData(kpi);
          setSubjectsError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setSubjectsError(extractApiErrorMessage(error, 'Không thể tải ngân hàng câu hỏi.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setSubjectsLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, [currentPage, rowsPerPage, searchTerm, sortBy, refreshVersion]);

  useEffect(() => {
    let isMounted = true;

    userService.getUsers({ per_page: 100 })
      .then(({ users }) => {
        if (isMounted) {
          setOwners(users);
          setOwnersError('');
        }
      })
      .catch((error) => {
        if (isMounted) {
          setOwnersError(extractApiErrorMessage(error, 'Không thể tải danh sách người sở hữu.'));
        }
      })
      .finally(() => {
        if (isMounted) {
          setOwnersLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, []);

  // Hiển thị Toast tiện ích
  const showToast = (msg) => {
    setToastMessage(msg);
    setTimeout(() => setToastMessage(''), 3000);
  };

  const paginatedSubjects = subjects;
  const totalPages = Math.max(1, paginationMeta.last_page);

  // Checkbox lựa chọn
  const isAllSelected =
    paginatedSubjects.length > 0 &&
    paginatedSubjects.every((s) => selectedIds.includes(s.id));

  const handleToggleSelectAll = () => {
    if (isAllSelected) {
      setSelectedIds([]);
    } else {
      setSelectedIds(paginatedSubjects.map((s) => s.id));
    }
  };

  const handleToggleSelectRow = (id) => {
    setSelectedIds((prev) =>
      prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]
    );
  };

  // Xóa đơn môn học
  const handleDeleteSubject = async (id, name) => {
    if (!window.confirm(`Bạn có chắc chắn muốn xóa môn học "${name}"?`)) {
      return;
    }

    try {
      await subjectService.deleteSubject(id);
      setSelectedIds((prev) => prev.filter((item) => item !== id));
      if (subjects.length === 1 && currentPage > 1) {
        setCurrentPage((page) => page - 1);
      }
      setRefreshVersion((version) => version + 1);
      showToast(`Đã xóa môn học "${name}" thành công.`);
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể xóa môn học.'));
    }
  };

  // Xóa hàng loạt
  const handleBulkDelete = async () => {
    if (!window.confirm(`Bạn có chắc chắn muốn xóa ${selectedIds.length} môn học đã chọn?`)) {
      return;
    }

    try {
      await subjectService.bulkAction(selectedIds, 'delete');
      setSelectedIds([]);
      if (selectedIds.length >= subjects.length && currentPage > 1) {
        setCurrentPage((page) => page - 1);
      }
      setRefreshVersion((version) => version + 1);
      showToast(`Đã xóa ${selectedIds.length} môn học.`);
    } catch (error) {
      showToast(extractApiErrorMessage(error, 'Không thể xóa các môn học đã chọn.'));
    }
  };

  // Mở modal thêm mới
  const handleOpenCreateModal = () => {
    setEditingSubject(null);
    setFormError('');
    setFormData({
      code: '',
      name: '',
      created_by: '',
      description: '',
    });
    setIsModalOpen(true);
  };

  // Mở modal sửa
  const handleOpenEditModal = (subject) => {
    setEditingSubject(subject);
    setIsEditModalOpen(true);
  };

  // Lưu môn học
  const handleSaveSubject = async (e) => {
    e.preventDefault();
    if (!formData.name.trim() || !formData.code.trim() || !formData.created_by) {
      setFormError('Vui lòng nhập tên, mã môn học và chọn người sở hữu.');
      return;
    }

    setIsSaving(true);
    setFormError('');
    try {
      await subjectService.createSubject({
        code: formData.code.trim(),
        name: formData.name.trim(),
        created_by: Number(formData.created_by),
        description: formData.description.trim(),
      });
      setIsModalOpen(false);
      setCurrentPage(1);
      setRefreshVersion((version) => version + 1);
      showToast(`Đã tạo môn học mới "${formData.name}".`);
    } catch (error) {
      setFormError(extractApiErrorMessage(error, 'Không thể tạo môn học.'));
    } finally {
      setIsSaving(false);
    }
  };

  const handleResetFilters = () => {
    setSearchTerm('');
    setSortBy('latest');
    showToast('Đã đặt lại bộ lọc.');
  };

  return (
    <div className="admin-subjects-container">
      {/* Toast thông báo */}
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

      {/* 1. Header Trang & Actions */}
      <div className="subjects-page-header">
        <div className="subjects-page-header__left">
          <h1 className="subjects-page-header__title">Ngân hàng câu hỏi</h1>
          <p className="subjects-page-header__subtitle">
            Quản lý môn học, mã học phần, mô tả và người sở hữu trong ngân hàng câu hỏi.
          </p>
        </div>

        <div className="subjects-page-header__actions">
          {/* Nút Xuất Excel */}
          <button
            type="button"
            className="btn-export-excel"
            onClick={() => showToast('Đang tạo và tải xuống danh sách ngân hàng câu hỏi...')}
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

          {/* Nút Thêm môn học */}
          <button
            type="button"
            className="btn-create-subject"
            onClick={handleOpenCreateModal}
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Thêm môn học</span>
          </button>
        </div>
      </div>

      {/* 2. KPI Highlights / Thống kê Tổng số môn học (130px) */}
      <div className="subjects-kpi-container">
        {/* Card 1: Tổng số môn học (Primary Metric Card theo Figma) */}
        <div className="subjects-kpi-card">
          <div className="subjects-kpi-meta">
            <span className="subjects-kpi-label">MÔN HỌC TRONG NGÂN HÀNG</span>
            <div className="subjects-kpi-value-row">
              <span className="subjects-kpi-number">{kpiData.total}</span>
              <span className="subjects-kpi-unit">môn học</span>
            </div>
          </div>
          <div className="subjects-kpi-icon-box">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
            </svg>
          </div>
        </div>

        {/* Card 2: Người sở hữu */}
        <div className="subjects-kpi-card subjects-kpi-card--secondary">
          <div className="subjects-kpi-meta">
            <span className="subjects-kpi-label">NGƯỜI SỞ HỮU</span>
            <div className="subjects-kpi-value-row">
              <span className="subjects-kpi-number">{kpiData.owners}</span>
              <span className="subjects-kpi-unit">người</span>
            </div>
          </div>
          <div className="subjects-kpi-icon-box subjects-kpi-icon-box--green">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <rect x="2" y="7" width="20" height="14" rx="2" ry="2" />
              <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
            </svg>
          </div>
        </div>
      </div>

      {/* 3. Thanh công cụ tìm kiếm và lọc */}
      <div className="subjects-toolbar-card">
        <div className="subjects-search-wrapper">
          <div className="subjects-search-box">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <input
              type="text"
              className="subjects-search-input"
              placeholder="Tìm theo tên, mã môn học hoặc người sở hữu..."
              value={searchTerm}
              onChange={(e) => {
                setSearchTerm(e.target.value);
                setCurrentPage(1);
              }}
            />
          </div>
          <button
            type="button"
            className="btn-search-primary"
            onClick={() => showToast(`Tìm thấy ${paginationMeta.total} môn học.`)}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <span>Tìm kiếm</span>
          </button>
        </div>

        <div className="subjects-filter-group">
          {/* Bộ lọc thời gian / sắp xếp */}
          <select
            className="subjects-filter-select"
            value={sortBy}
            onChange={(e) => {
              setSortBy(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="latest">Mới nhất</option>
            <option value="name-asc">Tên môn học (A - Z)</option>
            <option value="code-asc">Mã môn học (A - Z)</option>
          </select>

          {/* Nút đặt lại */}
          {(searchTerm || sortBy !== 'latest') && (
            <button
              type="button"
              className="btn-reset-filters"
              onClick={handleResetFilters}
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M2.5 2v6h6M21.5 22v-6h-6" />
                <path d="M22 11.5A10 10 0 0 0 3.2 7.2M2 12.5a10 10 0 0 0 18.8 4.3" />
              </svg>
              <span>Đặt lại</span>
            </button>
          )}
        </div>
      </div>

      {/* Bulk action toolbar khi có checkbox được chọn */}
      {selectedIds.length > 0 && (
        <div className="subjects-bulk-bar">
          <span>
            Đã chọn <strong>{selectedIds.length}</strong> môn học
          </span>
          <div className="subjects-bulk-actions">
            <button
              type="button"
              className="btn-bulk-delete"
              onClick={handleBulkDelete}
            >
              Xóa các mục đã chọn
            </button>
          </div>
        </div>
      )}

      {/* 4. Subject Management Table View */}
      <div className="subjects-table-card">
        <div className="subjects-table-wrapper">
          <table className="subjects-table">
            <thead>
              <tr>
                <th className="col-checkbox">
                  <input
                    type="checkbox"
                    className="custom-checkbox"
                    checked={isAllSelected}
                    onChange={handleToggleSelectAll}
                    aria-label="Chọn tất cả"
                  />
                </th>
                <th className="col-subject-name">TÊN MÔN HỌC</th>
                <th className="col-teacher">NGƯỜI SỞ HỮU / CREATED BY</th>
                <th className="col-actions">THAO TÁC</th>
              </tr>
            </thead>
            <tbody>
              {subjectsLoading && paginatedSubjects.length === 0 ? (
                <tr>
                  <td colSpan="4" className="subjects-empty-row">Đang tải ngân hàng câu hỏi...</td>
                </tr>
              ) : subjectsError ? (
                <tr>
                  <td colSpan="4" className="subjects-empty-row">{subjectsError}</td>
                </tr>
              ) : paginatedSubjects.length === 0 ? (
                <tr>
                  <td colSpan="4" className="subjects-empty-row">
                    Không tìm thấy môn học nào phù hợp với điều kiện tìm kiếm.
                  </td>
                </tr>
              ) : (
                paginatedSubjects.map((sub) => {
                  const isSelected = selectedIds.includes(sub.id);
                  return (
                    <tr
                      key={sub.id}
                      className={isSelected ? 'row-selected' : ''}
                    >
                      {/* Checkbox */}
                      <td className="col-checkbox">
                        <input
                          type="checkbox"
                          className="custom-checkbox"
                          checked={isSelected}
                          onChange={() => handleToggleSelectRow(sub.id)}
                          aria-label={`Chọn môn học ${sub.name}`}
                        />
                      </td>

                      {/* Tên môn học */}
                      <td>
                        <div className="subject-meta-container">
                          <div className="subject-name-row">
                            <span
                              className="subject-name-text"
                              title="Nhấn để xem thông tin môn học và ngân hàng câu hỏi"
                              onClick={() => navigate(`/admin/subjects/${sub.id}`)}
                            >
                              {sub.name}
                            </span>
                          </div>
                          <div className="subject-sub-meta">
                            <span className="subject-code-badge">{sub.code}</span>
                            {sub.description && <span>• {sub.description}</span>}
                          </div>
                        </div>
                      </td>

                      {/* Người sở hữu */}
                      <td>
                        <div className="subject-teacher-container">
                          <div className="teacher-avatar-circle avatar-blue-dark">
                            {sub.owner ? sub.owner.trim().split(/\s+/).slice(-2).map((word) => word[0]).join('').toUpperCase() : '—'}
                          </div>
                          <div className="teacher-info">
                            <span className="teacher-name-text">{sub.owner || 'Chưa phân công'}</span>
                            <span className="teacher-email-text">
                              {sub.created_by ? `ID ${sub.created_by}` : 'Chưa có người sở hữu'}
                            </span>
                          </div>
                        </div>
                      </td>

                      {/* Thao tác */}
                      <td>
                        <div className="subject-actions-cell">
                          {/* Nút Chỉnh sửa */}
                          <button
                            type="button"
                            className="btn-table-action btn-edit-action"
                            title="Chỉnh sửa môn học"
                            onClick={() => handleOpenEditModal(sub)}
                          >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                          </button>

                          {/* Nút Xóa */}
                          <button
                            type="button"
                            className="btn-table-action btn-delete-action"
                            title="Xóa môn học"
                            onClick={() => handleDeleteSubject(sub.id, sub.name)}
                          >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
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

        {/* 5. Academic Table Pagination Footer */}
        <div className="subjects-pagination-footer">
          <div className="pagination-status-group">
            <span className="pagination-status-text">
              Hiển thị {paginationMeta.total === 0 ? 0 : (currentPage - 1) * rowsPerPage + 1} - {Math.min(currentPage * rowsPerPage, paginationMeta.total)} trên tổng số {paginationMeta.total} môn học
            </span>

            <div className="pagination-rows-selector">
              <span className="pagination-rows-label">Số dòng:</span>
              <select
                className="pagination-rows-select"
                value={rowsPerPage}
                onChange={(e) => {
                  setRowsPerPage(Number(e.target.value));
                  setCurrentPage(1);
                }}
              >
                <option value={6}>6 / trang</option>
                <option value={10}>10 / trang</option>
                <option value={20}>20 / trang</option>
                <option value={50}>50 / trang</option>
              </select>
            </div>
          </div>

          <div className="pagination-buttons-group">
            {/* First Page */}
            <button
              type="button"
              className="pagination-btn"
              disabled={currentPage === 1}
              onClick={() => setCurrentPage(1)}
              title="Trang đầu"
            >
              «
            </button>

            {/* Prev Page */}
            <button
              type="button"
              className="pagination-btn"
              disabled={currentPage === 1}
              onClick={() => setCurrentPage((p) => Math.max(1, p - 1))}
              title="Trang trước"
            >
              ‹
            </button>

            {/* Page 1 */}
            <button
              type="button"
              className={`pagination-btn ${currentPage === 1 ? 'active' : ''}`}
              onClick={() => setCurrentPage(1)}
            >
              1
            </button>

            {totalPages >= 2 && (
              <button
                type="button"
                className={`pagination-btn ${currentPage === 2 ? 'active' : ''}`}
                onClick={() => setCurrentPage(2)}
              >
                2
              </button>
            )}

            {totalPages >= 3 && (
              <button
                type="button"
                className={`pagination-btn ${currentPage === 3 ? 'active' : ''}`}
                onClick={() => setCurrentPage(3)}
              >
                3
              </button>
            )}

            {totalPages >= 4 && (
              <button
                type="button"
                className={`pagination-btn ${currentPage === 4 ? 'active' : ''}`}
                onClick={() => setCurrentPage(4)}
              >
                4
              </button>
            )}

            {totalPages > 5 && <span className="pagination-ellipsis">...</span>}

            {totalPages > 4 && (
              <button
                type="button"
                className={`pagination-btn ${currentPage === totalPages ? 'active' : ''}`}
                onClick={() => setCurrentPage(totalPages)}
              >
                {totalPages}
              </button>
            )}

            {/* Next Page */}
            <button
              type="button"
              className="pagination-btn"
              disabled={currentPage === totalPages}
              onClick={() => setCurrentPage((p) => Math.min(totalPages, p + 1))}
              title="Trang tiếp"
            >
              ›
            </button>

            {/* Last Page */}
            <button
              type="button"
              className="pagination-btn"
              disabled={currentPage === totalPages}
              onClick={() => setCurrentPage(totalPages)}
              title="Trang cuối"
            >
              »
            </button>
          </div>
        </div>
      </div>

      {/* 6. Modal Tạo môn học */}
      {isModalOpen && (
        <div className="subject-modal-backdrop" onClick={() => !isSaving && setIsModalOpen(false)}>
          <div className="subject-modal-content" onClick={(e) => e.stopPropagation()}>
            <div className="subject-modal-header">
              <h2>Thêm môn học vào ngân hàng câu hỏi</h2>
              <button
                type="button"
                className="subject-modal-close-btn"
                onClick={() => setIsModalOpen(false)}
                disabled={isSaving}
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSaveSubject}>
              <div className="subject-modal-body">
                <div className="form-row">
                  <div className="form-group">
                    <label>
                      Mã môn học <span className="required">*</span>
                    </label>
                    <input
                      type="text"
                      className="form-input"
                      placeholder="VD: MATH-101"
                      value={formData.code}
                      onChange={(e) =>
                        setFormData({ ...formData, code: e.target.value.toUpperCase() })
                      }
                      required
                    />
                  </div>
                </div>

                <div className="form-group">
                  <label>Tên môn học <span className="required">*</span></label>
                  <input
                    type="text"
                    className="form-input"
                    placeholder="VD: Toán cao cấp 1 (Giải tích 1)"
                    value={formData.name}
                    onChange={(e) =>
                      setFormData({ ...formData, name: e.target.value })
                    }
                    required
                  />
                </div>

                <div className="form-group">
                  <label>Người sở hữu <span className="required">*</span></label>
                  <select
                    className="form-select"
                    value={formData.created_by}
                    onChange={(e) => setFormData({ ...formData, created_by: e.target.value })}
                    required
                    disabled={ownersLoading || owners.length === 0}
                  >
                    <option value="">
                      {ownersLoading ? 'Đang tải người dùng...' : 'Chọn người sở hữu'}
                    </option>
                    {owners.map((owner) => (
                      <option key={owner.id} value={owner.id}>
                        {owner.name} ({owner.email})
                      </option>
                    ))}
                  </select>
                  {ownersError && <span className="form-error">{ownersError}</span>}
                </div>

                <div className="form-group">
                  <label>Mô tả</label>
                  <textarea
                    className="form-input form-textarea"
                    value={formData.description}
                    onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                    placeholder="Nhập mô tả môn học..."
                    rows={3}
                  />
                </div>
                {formError && <span className="form-error">{formError}</span>}
              </div>

              <div className="subject-modal-footer">
                <button
                  type="button"
                  className="btn-secondary"
                  onClick={() => setIsModalOpen(false)}
                  disabled={isSaving}
                >
                  Hủy bỏ
                </button>
                <button type="submit" className="btn-primary" disabled={isSaving || ownersLoading}>
                  {isSaving ? 'Đang lưu...' : 'Tạo môn học'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal Chỉnh sửa môn học chuẩn Figma Auto Layout */}
      {isEditModalOpen && (
        <AdminSubjectEditModal
          isOpen={isEditModalOpen}
          onClose={() => setIsEditModalOpen(false)}
          subject={editingSubject}
          onSave={async (updatedData) => {
            await subjectService.updateSubject(editingSubject.id, {
              code: updatedData.code.trim(),
              name: updatedData.name.trim(),
              created_by: Number(updatedData.created_by),
              description: updatedData.description.trim(),
            });
            setRefreshVersion((version) => version + 1);
            showToast(`Đã lưu thay đổi cho môn học ${updatedData.code}!`);
          }}
        />
      )}
    </div>
  );
}

