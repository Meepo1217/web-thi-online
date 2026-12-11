import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { notificationService } from '../../../services/notificationService';
import './admin-notifications.css';

export default function AdminNotificationManagement() {
  const navigate = useNavigate();
  const [notifications, setNotifications] = useState([]);
  const [searchTerm, setSearchTerm] = useState('');
  const [typeFilter, setTypeFilter] = useState('all');
  const [targetFilter, setTargetFilter] = useState('all');
  const [timeFilter, setTimeFilter] = useState('all');
  const [selectedIds, setSelectedIds] = useState([]);
  const [toastMessage, setToastMessage] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [refreshKey, setRefreshKey] = useState(0);
  const [meta, setMeta] = useState({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
  });
  const [kpiData, setKpiData] = useState({
    total: 0,
    read: 0,
    unread: 0,
    emergency: 0,
  });

  // Phân trang
  const [currentPage, setCurrentPage] = useState(1);
  const [rowsPerPage, setRowsPerPage] = useState(10);

  // Modal tạo / chỉnh sửa thông báo
  const [isModalOpen, setIsModalOpen] = useState(false);
  const editingNotif = null;
  const [previewNotif, setPreviewNotif] = useState(null);

  const [formData, setFormData] = useState({
    title: '',
    type: 'guide',
    target: 'Toàn bộ người dùng',
    content: '',
    isEmergency: false,
  });

  // Hiển thị thông báo Toast
  const showToast = useCallback((msg) => {
    setToastMessage(msg);
    setTimeout(() => setToastMessage(''), 3000);
  }, []);

  useEffect(() => {
    let isCurrentRequest = true;

    notificationService.getNotifications({
      search: searchTerm,
      type: typeFilter,
      target: targetFilter,
      time: timeFilter,
      page: currentPage,
      per_page: rowsPerPage,
    })
      .then((result) => {
        if (!isCurrentRequest) {
          return;
        }

        if (currentPage > result.meta.last_page) {
          setCurrentPage(Math.max(1, result.meta.last_page));
          return;
        }

        setNotifications(result.notifications);
        setMeta(result.meta);
        setKpiData(result.kpi);
      })
      .catch((error) => {
        if (isCurrentRequest) {
          showToast(extractApiErrorMessage(error));
        }
      })
      .finally(() => {
        if (isCurrentRequest) {
          setIsLoading(false);
        }
      });

    return () => {
      isCurrentRequest = false;
    };
  }, [
    currentPage,
    refreshKey,
    rowsPerPage,
    searchTerm,
    showToast,
    targetFilter,
    timeFilter,
    typeFilter,
  ]);

  const paginatedNotifications = notifications;
  const totalPages = Math.max(1, meta.last_page);
  const firstVisibleRow = meta.total === 0 ? 0 : (currentPage - 1) * rowsPerPage + 1;
  const lastVisibleRow = meta.total === 0
    ? 0
    : firstVisibleRow + paginatedNotifications.length - 1;

  // Checkbox lựa chọn
  const isAllSelected =
    paginatedNotifications.length > 0 &&
    paginatedNotifications.every((n) => selectedIds.includes(n.id));

  const handleToggleSelectAll = () => {
    if (isAllSelected) {
      setSelectedIds([]);
    } else {
      setSelectedIds(paginatedNotifications.map((n) => n.id));
    }
  };

  const handleToggleSelectRow = (id) => {
    setSelectedIds((prev) =>
      prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]
    );
  };

  // Xóa đơn thông báo
  const handleDeleteNotif = async (id, title) => {
    if (window.confirm(`Bạn có chắc muốn xóa thông báo: "${title}"?`)) {
      try {
        await notificationService.deleteNotification(id);
        setSelectedIds((prev) => prev.filter((item) => item !== id));
        setRefreshKey((key) => key + 1);
        showToast(`Đã xóa thông báo "${title}".`);
      } catch (error) {
        showToast(extractApiErrorMessage(error));
      }
    }
  };

  // Xóa hàng loạt
  const handleBulkDelete = async () => {
    if (window.confirm(`Bạn có chắc muốn xóa ${selectedIds.length} thông báo đã chọn?`)) {
      try {
        const result = await notificationService.bulkAction(selectedIds, 'delete');
        setSelectedIds([]);
        setRefreshKey((key) => key + 1);
        showToast(result.message || `Đã xóa ${result.affected} thông báo.`);
      } catch (error) {
        showToast(extractApiErrorMessage(error));
      }
    }
  };

  // Chuyển sang trang tạo thông báo mới
  const handleOpenCreateModal = () => {
    navigate('/admin/notifications/create');
  };

  // Chuyển sang trang chỉnh sửa thông báo
  const handleOpenEditModal = (notif) => {
    navigate(`/admin/notifications/edit/${notif.id}`);
  };

  // Lưu thông báo (Tạo hoặc Cập nhật)
  const handleSaveNotif = async (e) => {
    e.preventDefault();
    if (!formData.title.trim() || !formData.content.trim()) {
      alert('Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo.');
      return;
    }

    try {
      if (editingNotif) {
        await notificationService.updateNotification(editingNotif.id, {
          title: formData.title,
          type: formData.type,
          content: formData.content,
        });
        showToast('Đã cập nhật thông báo thành công.');
      } else {
        const result = await notificationService.createNotification({
          title: formData.title,
          type: formData.type,
          target: formData.target,
          content: formData.content,
        });
        showToast(result.message || 'Đã phát hành thông báo mới thành công.');
      }

      setRefreshKey((key) => key + 1);
    } catch (error) {
      showToast(extractApiErrorMessage(error));
      return;
    }

    setIsModalOpen(false);
  };

  const handleResetFilters = () => {
    setSearchTerm('');
    setTypeFilter('all');
    setTargetFilter('all');
    setTimeFilter('all');
    setCurrentPage(1);
    showToast('Đã đặt lại tất cả bộ lọc tìm kiếm.');
  };

  return (
    <div className="admin-notifications-container">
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

      {/* 1. Page Header & Action Bar */}
      <div className="notifications-page-header">
        <div className="notifications-page-header__left">
          <h1 className="notifications-page-header__title">Quản lý thông báo</h1>
          <p className="notifications-page-header__subtitle">
            Quản trị các bản tin thông báo khảo thí, cảnh báo khẩn cấp và cập nhật quy chế hệ thống.
          </p>
        </div>

        <div className="notifications-page-header__actions">
          {/* Nút Xuất Excel */}
          <button
            type="button"
            className="btn-export-excel"
            onClick={() => showToast('Đang tạo và tải xuống file Excel danh sách thông báo...')}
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

          {/* Nút Tạo thông báo mới */}
          <button
            type="button"
            className="btn-create-notification"
            onClick={handleOpenCreateModal}
          >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <line x1="12" y1="5" x2="12" y2="19" />
              <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            <span>Tạo thông báo mới</span>
          </button>
        </div>
      </div>

      {/* 2. KPI Summary Cards (4 Cards chuẩn Figma) */}
      <div className="notifications-kpi-row">
        {/* Card 1: Tổng thông báo */}
        <div className="notifications-kpi-card">
          <div className="notifications-kpi-card__inner">
            <div className="notifications-kpi-card__left">
              <span className="notifications-kpi-card__label">TỔNG THÔNG BÁO</span>
              <span className="notifications-kpi-card__number">{kpiData.total}</span>
            </div>
            <div className="notifications-kpi-card__icon-box icon-total">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
              </svg>
            </div>
          </div>
        </div>

        {/* Card 2: Chưa đọc */}
        <div className="notifications-kpi-card">
          <div className="notifications-kpi-card__inner">
            <div className="notifications-kpi-card__left">
              <span className="notifications-kpi-card__label">CHƯA ĐỌC</span>
              <span className="notifications-kpi-card__number">{kpiData.unread}</span>
            </div>
            <div className="notifications-kpi-card__icon-box icon-published">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
              </svg>
            </div>
          </div>
        </div>

        {/* Card 3: Cảnh báo khẩn */}
        <div className="notifications-kpi-card">
          <div className="notifications-kpi-card__inner">
            <div className="notifications-kpi-card__left">
              <span className="notifications-kpi-card__label alert-label">CẢNH BÁO KHẨN</span>
              <span className="notifications-kpi-card__number alert-number">{kpiData.emergency}</span>
            </div>
            <div className="notifications-kpi-card__icon-box icon-alert">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" />
                <line x1="12" y1="17" x2="12.01" y2="17" />
              </svg>
            </div>
          </div>
        </div>

        {/* Card 4: Đã đọc */}
        <div className="notifications-kpi-card">
          <div className="notifications-kpi-card__inner">
            <div className="notifications-kpi-card__left">
              <span className="notifications-kpi-card__label">ĐÃ ĐỌC</span>
              <span className="notifications-kpi-card__number">{kpiData.read}</span>
            </div>
            <div className="notifications-kpi-card__icon-box icon-draft">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
              </svg>
            </div>
          </div>
        </div>
      </div>

      {/* 3. Search & Filter Controls */}
      <div className="notifications-filter-card">
        {/* Search bar */}
        <div className="notifications-search-box">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input
            type="text"
            className="notifications-search-input"
            placeholder="Tìm kiếm theo tiêu đề thông báo..."
            value={searchTerm}
            onChange={(e) => {
              setSearchTerm(e.target.value);
              setCurrentPage(1);
            }}
          />
        </div>

        {/* Filter Dropdowns */}
        <div className="notifications-filter-dropdowns">
          {/* Loại tin */}
          <select
            className="notifications-filter-select"
            value={typeFilter}
            onChange={(e) => {
              setTypeFilter(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="all">Tất cả loại tin</option>
            <option value="emergency">Khẩn cấp</option>
            <option value="appeal">Phúc khảo</option>
            <option value="session">Ca thi</option>
            <option value="rules">Quy chế</option>
            <option value="feature">Tính năng</option>
            <option value="guide">Hướng dẫn</option>
          </select>

          {/* Đối tượng */}
          <select
            className="notifications-filter-select"
            value={targetFilter}
            onChange={(e) => {
              setTargetFilter(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="all">Tất cả đối tượng</option>
            <option value="school">Toàn bộ người dùng</option>
            <option value="student">Thí sinh</option>
            <option value="teacher">Giảng viên</option>
          </select>

          {/* Thời gian */}
          <select
            className="notifications-filter-select"
            value={timeFilter}
            onChange={(e) => {
              setTimeFilter(e.target.value);
              setCurrentPage(1);
            }}
          >
            <option value="all">Khoảng thời gian</option>
            <option value="7d">7 ngày qua</option>
            <option value="30d">30 ngày qua</option>
            <option value="oct-2026">Tháng 10/2026</option>
          </select>

          {/* Action Lọc */}
          <button
            type="button"
            className="btn-filter-action"
            onClick={() => showToast(`Tìm thấy ${meta.total} thông báo phù hợp.`)}
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5">
              <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
            </svg>
            <span>Lọc dữ liệu</span>
          </button>

          {/* Nút Reset */}
          {(searchTerm || typeFilter !== 'all' || targetFilter !== 'all' || timeFilter !== 'all') && (
            <button
              type="button"
              className="btn-filter-reset"
              title="Đặt lại bộ lọc"
              onClick={handleResetFilters}
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M2.5 2v6h6M21.5 22v-6h-6" />
                <path d="M22 11.5A10 10 0 0 0 3.2 7.2M2 12.5a10 10 0 0 0 18.8 4.3" />
              </svg>
            </button>
          )}
        </div>
      </div>

      {/* Bulk action toolbar khi có checkbox được chọn */}
      {selectedIds.length > 0 && (
        <div className="notifications-bulk-bar">
          <span>
            Đã chọn <strong>{selectedIds.length}</strong> thông báo
          </span>
          <div className="notifications-bulk-actions">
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

      {/* 4. Main Notification Data Table */}
      <div className="notifications-table-card">
        <div className="notifications-table-wrapper">
          <table className="notifications-table">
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
                <th className="col-title">TIÊU ĐỀ THÔNG BÁO</th>
                <th className="col-type">PHÂN LOẠI</th>
                <th className="col-time">THỜI GIAN</th>
                <th className="col-actions">THAO TÁC</th>
              </tr>
            </thead>
            <tbody>
              {isLoading ? (
                <tr>
                  <td colSpan="5" className="notifications-empty-row">
                    Đang tải thông báo...
                  </td>
                </tr>
              ) : paginatedNotifications.length === 0 ? (
                <tr>
                  <td colSpan="5" className="notifications-empty-row">
                    Không tìm thấy thông báo nào phù hợp với bộ lọc hiện tại.
                  </td>
                </tr>
              ) : (
                paginatedNotifications.map((notif) => {
                  const isSelected = selectedIds.includes(notif.id);
                  return (
                    <tr
                      key={notif.id}
                      className={`
                        ${notif.isEmergency ? 'row-emergency' : ''}
                        ${isSelected ? 'row-selected' : ''}
                      `}
                    >
                      {/* Checkbox */}
                      <td className="col-checkbox">
                        <input
                          type="checkbox"
                          className="custom-checkbox"
                          checked={isSelected}
                          onChange={() => handleToggleSelectRow(notif.id)}
                          aria-label={`Chọn thông báo ${notif.title}`}
                        />
                      </td>

                      {/* Tiêu đề & Đối tượng */}
                      <td>
                        <div className="notification-title-container">
                          <span
                            className="notification-title-link"
                            title={notif.title}
                            onClick={() => navigate(`/admin/notifications/${notif.id}`)}
                          >
                            {notif.title}
                          </span>
                          <span className="notification-target-badge">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                              <circle cx="9" cy="7" r="4" />
                              <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                              <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>Gửi tới: {notif.target}</span>
                          </span>
                        </div>
                      </td>

                      {/* Phân loại badge */}
                      <td>
                        <span className={`type-badge ${notif.badgeClass || 'type-guide'}`}>
                          {notif.typeLabel}
                        </span>
                      </td>

                      {/* Thời gian */}
                      <td>
                        <div className="time-cell-container">
                          <span className="time-cell-hour">{notif.time}</span>
                          <span className="time-cell-date">{notif.date}</span>
                        </div>
                      </td>

                      {/* Thao tác */}
                      <td>
                        <div className="actions-cell-container">
                          {/* Sửa */}
                          <button
                            type="button"
                            className="btn-table-action btn-edit-action"
                            title="Chỉnh sửa thông báo"
                            onClick={() => handleOpenEditModal(notif)}
                          >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                            </svg>
                          </button>

                          {/* Xóa */}
                          <button
                            type="button"
                            className="btn-table-action btn-delete-action"
                            title="Xóa thông báo"
                            onClick={() => handleDeleteNotif(notif.id, notif.title)}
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

        {/* 5. Table Footer / Pagination */}
        <div className="notifications-pagination-footer">
          <div className="pagination-status-group">
            <span className="pagination-status-text">
              Hiển thị {firstVisibleRow} - {lastVisibleRow} trên tổng số {meta.total} thông báo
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

      {/* 6. Modal Tạo / Chỉnh sửa thông báo */}
      {isModalOpen && (
        <div className="notification-modal-backdrop" onClick={() => setIsModalOpen(false)}>
          <div className="notification-modal-content" onClick={(e) => e.stopPropagation()}>
            <div className="notification-modal-header">
              <h2>{editingNotif ? 'Chỉnh sửa thông báo' : 'Tạo thông báo mới'}</h2>
              <button
                type="button"
                className="notification-modal-close-btn"
                onClick={() => setIsModalOpen(false)}
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSaveNotif}>
              <div className="notification-modal-body">
                <div className="form-group">
                  <label>
                    Tiêu đề thông báo <span className="required">*</span>
                  </label>
                  <input
                    type="text"
                    className="form-input"
                    placeholder="VD: [KHẨN CẤP] Bảo trì hệ thống máy chủ thi trực tuyến"
                    value={formData.title}
                    onChange={(e) => setFormData({ ...formData, title: e.target.value })}
                    required
                  />
                </div>

                <div className="form-row">
                  <div className="form-group">
                    <label>Phân loại thông báo</label>
                    <select
                      className="form-select"
                      value={formData.type}
                      onChange={(e) =>
                        setFormData({
                          ...formData,
                          type: e.target.value,
                          isEmergency: e.target.value === 'emergency',
                        })
                      }
                    >
                      <option value="emergency">Khẩn cấp (Cảnh báo đỏ)</option>
                      <option value="appeal">Phúc khảo điểm thi</option>
                      <option value="session">Ca thi / Phòng thi</option>
                      <option value="rules">Quy chế thi</option>
                      <option value="feature">Tính năng hệ thống</option>
                      <option value="guide">Hướng dẫn thí sinh</option>
                    </select>
                  </div>

                  <div className="form-group">
                    <label>Đối tượng người nhận</label>
                    <select
                      className="form-select"
                      value={formData.target}
                      onChange={(e) => setFormData({ ...formData, target: e.target.value })}
                    >
                      <option value="Toàn bộ người dùng">Toàn bộ người dùng</option>
                      <option value="Thí sinh">Thí sinh</option>
                      <option value="Giảng viên">Giảng viên</option>
                    </select>
                  </div>
                </div>

                <div className="form-group">
                  <label>
                    Nội dung thông báo chi tiết <span className="required">*</span>
                  </label>
                  <textarea
                    rows={4}
                    className="form-textarea"
                    placeholder="Nhập nội dung đầy đủ của thông báo gửi tới người dùng..."
                    value={formData.content}
                    onChange={(e) => setFormData({ ...formData, content: e.target.value })}
                    required
                  />
                </div>

                <div className="form-group">
                  <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer' }}>
                    <input
                      type="checkbox"
                      checked={formData.isEmergency}
                      onChange={(e) => setFormData({ ...formData, isEmergency: e.target.checked })}
                    />
                    <span style={{ fontSize: '13px', fontWeight: 600, color: '#BA1A1A' }}>
                      Ghim ưu tiên và hiển thị cảnh báo đỏ trên thanh tiêu đề
                    </span>
                  </label>
                </div>
              </div>

              <div className="notification-modal-footer">
                <button
                  type="button"
                  className="btn-secondary"
                  onClick={() => setIsModalOpen(false)}
                >
                  Hủy bỏ
                </button>
                <button type="submit" className="btn-primary">
                  {editingNotif ? 'Lưu thay đổi' : 'Phát hành ngay'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* 7. Modal Xem chi tiết thông báo */}
      {previewNotif && (
        <div className="notification-modal-backdrop" onClick={() => setPreviewNotif(null)}>
          <div className="notification-modal-content" onClick={(e) => e.stopPropagation()}>
            <div className="notification-modal-header">
              <h2>Chi tiết thông báo</h2>
              <button
                type="button"
                className="notification-modal-close-btn"
                onClick={() => setPreviewNotif(null)}
              >
                ✕
              </button>
            </div>
            <div className="notification-modal-body">
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                <span className={`type-badge ${previewNotif.badgeClass}`}>
                  {previewNotif.typeLabel}
                </span>
                <span style={{ fontSize: '12px', color: '#64748B' }}>
                  {previewNotif.time} ngày {previewNotif.date}
                </span>
              </div>
              <h3 style={{ fontSize: '17px', color: '#0B1C30', margin: '0 0 12px 0', lineHeight: 1.4 }}>
                {previewNotif.title}
              </h3>
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px solid #E2E8F0',
                  borderRadius: '6px',
                  padding: '14px',
                  fontSize: '14px',
                  lineHeight: '1.6',
                  color: '#334155',
                }}
              >
                {previewNotif.content}
              </div>
              <div style={{ fontSize: '12.5px', color: '#64748B', marginTop: '12px' }}>
                <strong>Đối tượng gửi:</strong> {previewNotif.target}
              </div>
            </div>
            <div className="notification-modal-footer">
              <button
                type="button"
                className="btn-secondary"
                onClick={() => setPreviewNotif(null)}
              >
                Đóng
              </button>
              <button
                type="button"
                className="btn-primary"
                onClick={() => {
                  const notifToEdit = previewNotif;
                  setPreviewNotif(null);
                  handleOpenEditModal(notifToEdit);
                }}
              >
                Chỉnh sửa
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

