import { adminHttpClient as apiClient } from './apiClient';

export const systemVisitService = {
  async recordSession(sessionId) {
    await apiClient.post('/system-visits', { session_id: sessionId });
  },
};
