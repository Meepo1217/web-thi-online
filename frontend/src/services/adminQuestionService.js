import { adminHttpClient as apiClient } from './apiClient';

export const questionService = {
  async getQuestions(chapterId, params = {}) {
    const response = await apiClient.get(`/admin/chapters/${chapterId}/questions`, { params });

    return {
      questions: response.data.data,
      meta: response.data.meta,
    };
  },

  async getQuestion(chapterId, questionId) {
    const response = await apiClient.get(`/admin/chapters/${chapterId}/questions/${questionId}`);

    return response.data.data;
  },

  async createQuestion(chapterId, data) {
    const response = await apiClient.post(`/admin/chapters/${chapterId}/questions`, data);

    return response.data.data;
  },

  async updateQuestion(chapterId, questionId, data) {
    const response = await apiClient.put(`/admin/chapters/${chapterId}/questions/${questionId}`, data);

    return response.data.data;
  },

  async deleteQuestion(chapterId, questionId) {
    const response = await apiClient.delete(`/admin/chapters/${chapterId}/questions/${questionId}`);

    return response.data;
  },
};
