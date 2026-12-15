import { adminHttpClient as apiClient } from './apiClient';

export const chapterService = {
  async getChapters(subjectId) {
    const response = await apiClient.get(`/admin/subjects/${subjectId}/chapters`);

    return response.data.data;
  },

  async getChapter(subjectId, chapterId) {
    const response = await apiClient.get(`/admin/subjects/${subjectId}/chapters/${chapterId}`);

    return response.data.data;
  },

  async createChapter(subjectId, data) {
    const response = await apiClient.post(`/admin/subjects/${subjectId}/chapters`, data);

    return response.data.data;
  },

  async updateChapter(subjectId, chapterId, data) {
    const response = await apiClient.put(`/admin/subjects/${subjectId}/chapters/${chapterId}`, data);

    return response.data.data;
  },

  async deleteChapter(subjectId, chapterId) {
    const response = await apiClient.delete(`/admin/subjects/${subjectId}/chapters/${chapterId}`);

    return response.data;
  },
};
