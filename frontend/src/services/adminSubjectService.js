import { adminHttpClient as apiClient } from './apiClient';

export const subjectService = {
  async getSubjects(params = {}) {
    const response = await apiClient.get('/admin/subjects', { params });

    return {
      subjects: response.data.data,
      meta: response.data.meta,
      kpi: response.data.kpi,
    };
  },

  async getSubject(id) {
    const response = await apiClient.get(`/admin/subjects/${id}`);

    return response.data.data;
  },

  async createSubject(data) {
    const response = await apiClient.post('/admin/subjects', data);

    return response.data.data;
  },

  async updateSubject(id, data) {
    const response = await apiClient.put(`/admin/subjects/${id}`, data);

    return response.data.data;
  },

  async deleteSubject(id) {
    const response = await apiClient.delete(`/admin/subjects/${id}`);

    return response.data;
  },

  async bulkAction(ids, action) {
    const response = await apiClient.post('/admin/subjects/bulk', { ids, action });

    return response.data;
  },
};
