import { adminHttpClient as apiClient } from './apiClient';

const EMPTY_META = {
  current_page: 1,
  last_page: 1,
  per_page: 10,
  total: 0,
};

const EMPTY_KPI = {
  total: 0,
  attempts: 0,
  active: 0,
  locked: 0,
};

export const examService = {
  async getExams(params = {}, signal) {
    const response = await apiClient.get('/admin/exams', { params, signal });

    return {
      exams: response.data?.data || [],
      meta: response.data?.meta || EMPTY_META,
      kpi: response.data?.kpi || EMPTY_KPI,
    };
  },

  async getExam(id) {
    const response = await apiClient.get(`/admin/exams/${id}`);

    return response.data?.data;
  },

  async createExam(data) {
    const response = await apiClient.post('/admin/exams', data);

    return response.data?.data;
  },

  async updateExam(id, data) {
    const response = await apiClient.put(`/admin/exams/${id}`, data);

    return response.data?.data;
  },

  async updateStatus(id, status) {
    const response = await apiClient.patch(`/admin/exams/${id}/status`, { status });

    return response.data?.data;
  },

  async deleteExam(id) {
    const response = await apiClient.delete(`/admin/exams/${id}`);

    return response.data;
  },

  async bulkAction(ids, action) {
    const response = await apiClient.post('/admin/exams/bulk', { ids, action });

    return response.data;
  },
};
