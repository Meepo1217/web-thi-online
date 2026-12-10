import apiClient, { TOKEN_KEY } from './apiClient';

export const authService = {
  async login(email, password) {
    const { data } = await apiClient.post('/auth/login', { email, password });
    if (data?.data?.token) {
      localStorage.setItem(TOKEN_KEY, data.data.token);
    }
    return data;
  },

  async logout() {
    try {
      await apiClient.post('/auth/logout');
    } finally {
      localStorage.removeItem(TOKEN_KEY);
    }
  },

  async me() {
    const { data } = await apiClient.get('/auth/me');
    return data;
  },
};
