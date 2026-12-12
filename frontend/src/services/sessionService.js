import apiClient from './apiClient';

export const sessionService = {
  async getSessions(params = {}) {
    const { data } = await apiClient.get('/teacher/sessions', {
      params: { per_page: 50, ...params },
    });
    return data;
  },

  async getSessionDetail(id) {
    const { data } = await apiClient.get(`/teacher/sessions/${id}`);
    return data;
  },

  async createSession(payload) {
    const { data } = await apiClient.post('/teacher/sessions', payload);
    return data;
  },

  async updateSession(id, payload) {
    const { data } = await apiClient.put(`/teacher/sessions/${id}`, payload);
    return data;
  },

  async extendTime(id, extraMinutes = 10) {
    const { data } = await apiClient.patch(`/teacher/sessions/${id}/extend-time`, {
      extra_minutes: extraMinutes,
    });
    return data;
  },

  async forceEnd(id) {
    const { data } = await apiClient.post(`/teacher/sessions/${id}/force-end`);
    return data;
  },

  async deleteSession(id) {
    const { data } = await apiClient.delete(`/teacher/sessions/${id}`);
    return data;
  },
};
