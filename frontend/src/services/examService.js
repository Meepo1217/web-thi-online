import apiClient from './apiClient';
import { triggerBlobDownload } from './templateService';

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

  async importExcel(examId, { file, chapterId = null, mode = 'append' }) {
    const formData = new FormData();
    formData.append('file', file);
    if (chapterId !== null && chapterId !== undefined && chapterId !== '') {
      formData.append('chapter_id', String(chapterId));
    }
    formData.append('mode', mode);
    const { data } = await apiClient.post(`/teacher/exams/${examId}/import-excel`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },

  async importWord(examId, { file, chapterId = null, mode = 'append' }) {
    const formData = new FormData();
    formData.append('file', file);
    if (chapterId !== null && chapterId !== undefined && chapterId !== '') {
      formData.append('chapter_id', String(chapterId));
    }
    formData.append('mode', mode);
    const { data } = await apiClient.post(`/teacher/exams/${examId}/import-word`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },

  async exportWord(examId, params = {}) {
    const response = await apiClient.get(`/teacher/exams/${examId}/export-word`, {
      params,
      responseType: 'blob',
    });
    return triggerBlobDownload(response, `De_Thi_${examId}.docx`);
  },

  async exportExcel(examId, params = {}) {
    const response = await apiClient.get(`/teacher/exams/${examId}/export-excel`, {
      params,
      responseType: 'blob',
    });
    return triggerBlobDownload(response, `De_Thi_${examId}.xlsx`);
  },
};
