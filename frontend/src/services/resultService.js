import apiClient from './apiClient';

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
};
