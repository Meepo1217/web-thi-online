import apiClient from './apiClient';

const CARD_PALETTES = [
  { accentColor: '#0051D5', badgeBg: '#E5EEFF', iconBg: '#E5EEFF' },
  { accentColor: '#131B2E', badgeBg: '#DCE9FF', iconBg: '#DCE9FF' },
  { accentColor: '#069669', badgeBg: '#EFF4FF', iconBg: '#EFF4FF' },
  { accentColor: '#7C3AED', badgeBg: '#F3E8FF', iconBg: '#F3E8FF' },
  { accentColor: '#D97706', badgeBg: '#FEF3C7', iconBg: '#FEF3C7' },
  { accentColor: '#565E74', badgeBg: '#F1F5F9', iconBg: '#F1F5F9' },
];

export function mapSubjectToFolderCard(subject, index = 0, mode = 'question') {
  const palette = CARD_PALETTES[index % CARD_PALETTES.length];
  const questionsCount = subject.questions_count ?? 0;
  const examsCount = subject.exams_count ?? 0;
  const chaptersCount = subject.chapters_count ?? 0;
  const initial = (subject.name || subject.code || 'M').trim().charAt(0).toUpperCase();

  return {
    id: subject.id,
    code: subject.code,
    grade: `${chaptersCount} chương`,
    title: subject.name,
    description: subject.description || 'Chưa có mô tả cho môn học này.',
    totalQuestions: mode === 'exam' ? `${examsCount} đề` : `${questionsCount} câu`,
    totalExams: String(examsCount),
    questionsCount,
    examsCount,
    chaptersCount,
    authorInitial: initial,
    authorBg: palette.accentColor,
    authorName: 'Giảng viên',
    accentColor: palette.accentColor,
    badgeBg: palette.badgeBg,
    badgeColor: palette.accentColor,
    iconBg: palette.iconBg,
    iconColor: palette.accentColor,
    createdAt: subject.created_at,
  };
}

export function mapChapterToCard(chapter) {
  return {
    id: chapter.id,
    subjectId: chapter.subject_id,
    order: chapter.order,
    title: chapter.name,
    questionCount: chapter.questions_count ?? 0,
    examCount: chapter.exams_count ?? 0,
    examCriteriaCount: chapter.exam_criteria_count ?? 0,
    status: 'active',
  };
}

export const subjectService = {
  async getSubjects(params = {}) {
    const { data } = await apiClient.get('/teacher/subjects', {
      params: { per_page: 100, ...params },
    });
    return data;
  },

  async getSubjectDetail(id) {
    const { data } = await apiClient.get(`/teacher/subjects/${id}`);
    return data;
  },

  async createSubject(payload) {
    const { data } = await apiClient.post('/teacher/subjects', payload);
    return data;
  },

  async updateSubject(id, payload) {
    const { data } = await apiClient.put(`/teacher/subjects/${id}`, payload);
    return data;
  },

  async deleteSubject(id) {
    const { data } = await apiClient.delete(`/teacher/subjects/${id}`);
    return data;
  },

  async getChapters(subjectId) {
    const { data } = await apiClient.get(`/teacher/subjects/${subjectId}/chapters`);
    return data;
  },

  async createChapter(subjectId, payload) {
    const { data } = await apiClient.post(`/teacher/subjects/${subjectId}/chapters`, payload);
    return data;
  },

  async updateChapter(chapterId, payload) {
    const { data } = await apiClient.put(`/teacher/chapters/${chapterId}`, payload);
    return data;
  },

  async deleteChapter(chapterId) {
    const { data } = await apiClient.delete(`/teacher/chapters/${chapterId}`);
    return data;
  },
};
