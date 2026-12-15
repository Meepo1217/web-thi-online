import { adminHttpClient as apiClient } from './apiClient';

export const notificationService = {
  async getNotifications(params = {}) {
    const response = await apiClient.get('/admin/notifications', { params });

    return {
      notifications: response.data?.data || [],
      meta: response.data?.meta || {
        current_page: 1,
        last_page: 1,
        per_page: params.per_page || 10,
        total: 0,
      },
      kpi: response.data?.kpi || {
        total: 0,
        read: 0,
        unread: 0,
        emergency: 0,
      },
    };
  },

  async getNotification(id) {
    const response = await apiClient.get(`/admin/notifications/${id}`);
    return response.data?.data;
  },

  async createNotification(data) {
    const response = await apiClient.post('/admin/notifications', data);
    return response.data;
  },

  async updateNotification(id, data) {
    const response = await apiClient.put(`/admin/notifications/${id}`, data);
    return response.data?.data;
  },

  async setReadState(id, isRead) {
    const response = await apiClient.patch(`/admin/notifications/${id}/status`, {
      is_read: isRead,
    });
    return response.data?.data;
  },

  async deleteNotification(id) {
    const response = await apiClient.delete(`/admin/notifications/${id}`);
    return response.data;
  },

  async bulkAction(ids, action) {
    const response = await apiClient.post('/admin/notifications/bulk', { ids, action });
    return response.data;
  },

  async getHeaderNotifications(params = {}) {
    const response = await apiClient.get('/notifications', { params });
    return {
      notifications: response.data?.data || [],
      unreadCount: Number(response.data?.unread_count ?? 0),
    };
  },

  async markAsRead(id, params = {}) {
    const response = await apiClient.patch(`/notifications/${id}/read`, params);
    return {
      notification: response.data?.data,
      unreadCount: Number(response.data?.unread_count ?? 0),
    };
  },

  async markAllAsRead(params = {}) {
    const response = await apiClient.patch('/notifications/read-all', params);
    return {
      affected: Number(response.data?.affected ?? 0),
      unreadCount: Number(response.data?.unread_count ?? 0),
    };
  },
};
