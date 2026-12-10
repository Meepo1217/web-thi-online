import apiClient from './apiClient';

export const studentService = {
  async getStudents(params = {}) {
    const { data } = await apiClient.get('/teacher/students', {
      params: { per_page: 100, ...params },
    });
    return data;
  },

  async getStudentDetail(id) {
    const { data } = await apiClient.get(`/teacher/students/${id}`);
    return data;
  },
};
