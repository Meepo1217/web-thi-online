import apiClient from './apiClient';
import { triggerBlobDownload } from './templateService';

export const resultService = {
  async getSessionSummaries(params = {}) {
    const { data } = await apiClient.get('/teacher/results/sessions', {
      params: { per_page: 50, ...params },
    });
    return data;
  },

  async getSessionResults(sessionId, params = {}) {
    const { data } = await apiClient.get(`/teacher/results/sessions/${sessionId}`, {
      params: { per_page: 100, ...params },
    });
    return data;
  },

  async getResultDetail(resultId) {
    const { data } = await apiClient.get(`/teacher/results/${resultId}`);
    return data;
  },

  async getDashboardOverview() {
    const { data } = await apiClient.get('/teacher/dashboard');
    return data;
  },

  async exportSessionExcel(sessionId) {
    const response = await apiClient.get(`/teacher/results/sessions/${sessionId}/export-excel`, {
      responseType: 'blob',
    });
    return triggerBlobDownload(response, `Bang_Diem_CaThi_${sessionId}.xlsx`);
  },
};
