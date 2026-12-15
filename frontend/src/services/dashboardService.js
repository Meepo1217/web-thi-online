import { adminHttpClient as apiClient } from './apiClient';

export const dashboardService = {
  async getDashboard(year, signal) {
    const response = await apiClient.get('/admin/dashboard', {
      params: { year },
      signal,
    });

    if (response.data?.status !== 'success' || !response.data?.data) {
      throw new Error(response.data?.message || 'Dữ liệu Dashboard không đúng định dạng.');
    }

    return response.data.data;
  },
};
