import apiClient from './apiClient';

export const profileService = {
  async updateProfile(payload) {
    const { data } = await apiClient.put('/teacher/profile', payload);
    return data;
  },

  async changePassword(payload) {
    const { data } = await apiClient.put('/teacher/password', payload);
    return data;
  },
};
