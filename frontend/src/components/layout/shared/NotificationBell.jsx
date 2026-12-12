import { useCallback, useEffect, useRef, useState } from 'react';
import { useAuth } from '../../../context/AuthContext';
import { extractApiErrorMessage } from '../../../services/apiClient';
import { notificationService } from '../../../services/notificationService';

export default function NotificationBell({
  buttonClassName,
  ariaLabel = 'Thông báo',
  renderIcon,
  onNotificationClick,
}) {
  const { user } = useAuth();
  const [isOpen, setIsOpen] = useState(false);
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [errorMessage, setErrorMessage] = useState('');
  const [isMarkingAll, setIsMarkingAll] = useState(false);
  const wrapRef = useRef(null);

  const recipientParams = {
    ...(user?.id ? { user_id: user.id } : {}),
    ...(user?.email ? { email: user.email } : {}),
    ...(user?.role ? { role: user.role } : {}),
  };

  const fetchNotifications = useCallback(async () => {
    setIsLoading(true);
    setErrorMessage('');
    try {
      const result = await notificationService.getHeaderNotifications({
        ...recipientParams,
        limit: 10,
      });
      setNotifications(result.notifications);
      setUnreadCount(result.unreadCount);
    } catch (error) {
      setErrorMessage(extractApiErrorMessage(error, 'Không thể tải thông báo.'));
    } finally {
      setIsLoading(false);
    }
  }, [user?.id, user?.email, user?.role]);

  useEffect(() => {
    fetchNotifications();
  }, [fetchNotifications]);

  useEffect(() => {
    function handleClickOutside(event) {
      if (wrapRef.current && !wrapRef.current.contains(event.target)) {
        setIsOpen(false);
      }
    }
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const handleToggleOpen = () => {
    const nextOpen = !isOpen;
    setIsOpen(nextOpen);
    if (nextOpen) {
      fetchNotifications();
    }
  };

  const handleItemClick = async (item) => {
    if (!item.is_read) {
      try {
        const result = await notificationService.markAsRead(item.id, recipientParams);
        setNotifications((prev) =>
          prev.map((n) => (n.id === item.id ? { ...n, is_read: true } : n))
        );
        setUnreadCount(result.unreadCount);
      } catch (error) {
        setErrorMessage(extractApiErrorMessage(error, 'Không thể đánh dấu đã đọc.'));
      }
    }

    if (onNotificationClick) {
      setIsOpen(false);
      onNotificationClick(item);
    }
  };

  const handleMarkAllAsRead = async () => {
    if (unreadCount === 0 || isMarkingAll) {
      return;
    }
    setIsMarkingAll(true);
    try {
      const result = await notificationService.markAllAsRead(recipientParams);
      setNotifications((prev) => prev.map((n) => ({ ...n, is_read: true })));
      setUnreadCount(result.unreadCount);
    } catch (error) {
      setErrorMessage(extractApiErrorMessage(error, 'Không thể đánh dấu tất cả đã đọc.'));
    } finally {
      setIsMarkingAll(false);
    }
  };

  return (
    <div className="header-bell-wrap" ref={wrapRef}>
      <button
        type="button"
        className={buttonClassName}
        title={unreadCount > 0 ? `${ariaLabel} (${unreadCount} chưa đọc)` : ariaLabel}
        aria-label={ariaLabel}
        aria-expanded={isOpen}
        onClick={handleToggleOpen}
      >
        {renderIcon()}
        {unreadCount > 0 && (
          <span className="header-bell-count-badge">
            {unreadCount > 99 ? '99+' : unreadCount}
          </span>
        )}
      </button>

      {isOpen && (
        <div className="header-bell-popover" role="dialog" aria-label="Danh sách thông báo">
          <div className="header-bell-popover__header">
            <h4 className="header-bell-popover__title">
              Thông báo {unreadCount > 0 ? `(${unreadCount})` : ''}
            </h4>
            <button
              type="button"
              className="header-bell-popover__mark-all"
              disabled={unreadCount === 0 || isMarkingAll}
              onClick={handleMarkAllAsRead}
            >
              {isMarkingAll ? 'Đang xử lý...' : 'Đánh dấu tất cả đã đọc'}
            </button>
          </div>

          <div className="header-bell-popover__body">
            {isLoading ? (
              <div className="header-bell-popover__state">Đang tải thông báo...</div>
            ) : errorMessage ? (
              <div className="header-bell-popover__state">
                <div>{errorMessage}</div>
                <button
                  type="button"
                  className="header-bell-popover__retry"
                  onClick={fetchNotifications}
                >
                  Thử lại
                </button>
              </div>
            ) : notifications.length === 0 ? (
              <div className="header-bell-popover__state">Chưa có thông báo nào.</div>
            ) : (
              notifications.map((item) => (
                <button
                  key={item.id}
                  type="button"
                  className={`header-bell-item ${item.is_read ? '' : 'unread'}`}
                  onClick={() => handleItemClick(item)}
                >
                  <div className="header-bell-item__top">
                    <span className="header-bell-item__title">{item.title}</span>
                    {!item.is_read && <span className="header-bell-item__dot" aria-label="Chưa đọc" />}
                  </div>
                  {item.content && (
                    <span className="header-bell-item__content">{item.content}</span>
                  )}
                  <span className="header-bell-item__meta">
                    {item.type_label} • {item.time} {item.date}
                  </span>
                </button>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  );
}

