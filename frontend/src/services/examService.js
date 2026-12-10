import apiClient from './apiClient';

export const examService = {
  async getExams(params = {}) {
    const { data } = await apiClient.get('/teacher/exams', {
      params: { per_page: 50, ...params },
    });
    return data;
  },

  async getExamDetail(id) {
    const { data } = await apiClient.get(`/teacher/exams/${id}`);
    return data;
  },

  async createExam(payload) {
    const { data } = await apiClient.post('/teacher/exams', payload);
    return data;
  },

  async updateExam(id, payload) {
    const { data } = await apiClient.put(`/teacher/exams/${id}`, payload);
    return data;
  },

  async updateExamStatus(id, status) {
    const { data } = await apiClient.patch(`/teacher/exams/${id}/status`, { status });
    return data;
  },

  async deleteExam(id) {
    const { data } = await apiClient.delete(`/teacher/exams/${id}`);
    return data;
  },

  async syncQuestions(id, questions) {
    const { data } = await apiClient.put(`/teacher/exams/${id}/questions`, { questions });
    return data;
  },

  async syncCriteria(id, criteria) {
    const { data } = await apiClient.put(`/teacher/exams/${id}/criteria`, { criteria });
    return data;
  },

  async autoGenerateExam(payload) {
    const { data } = await apiClient.post('/teacher/exams/auto-generate', payload);
    return data;
  },
};
