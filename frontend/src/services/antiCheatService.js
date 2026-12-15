import apiClient from './apiClient';

export const antiCheatService = {
  /**
   * Gửi sự kiện vi phạm chống gian lận từ máy thí sinh lên Backend.
   */
  async recordViolation(examResultId, { type, detail = '' }) {
    const { data } = await apiClient.post(
      `/student/results/${examResultId}/violations`,
      { type, detail }
    );
    return data;
  },

  /**
   * Lấy ảnh chụp giám sát phòng thi trực tiếp (Giảng viên / Admin).
   */
  async getSessionMonitor(sessionId) {
    const { data } = await apiClient.get(`/teacher/sessions/${sessionId}/monitor`);
    return data;
  },

  /**
   * Lấy toàn bộ nhật ký vi phạm của 1 bài làm thí sinh.
   */
  async getResultViolations(examResultId) {
    const { data } = await apiClient.get(`/teacher/results/${examResultId}/violations`);
    return data;
  },

  /**
   * Giám thị gửi cảnh báo nhắc nhở thí sinh.
   */
  async warnStudent(examResultId, message) {
    const { data } = await apiClient.post(`/teacher/results/${examResultId}/warn`, {
      message,
    });
    return data;
  },

  /**
   * Giám thị thu bài trực tiếp 1 thí sinh đang làm bài & chấm điểm ngay.
   */
  async collectStudent(examResultId) {
    const { data } = await apiClient.post(`/teacher/results/${examResultId}/collect`);
    return data;
  },

  /**
   * Giám thị đình chỉ thi & chốt điểm (chọn 0 điểm hoặc chấm theo % phạt).
   */
  async disqualifyStudent(examResultId, { reason, zeroScore = true }) {
    const { data } = await apiClient.post(`/teacher/results/${examResultId}/disqualify`, {
      reason,
      zero_score: zeroScore,
    });
    return data;
  },
};
