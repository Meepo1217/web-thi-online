import apiClient from './apiClient';
import { triggerBlobDownload } from './templateService';

const DIFFICULTY_TO_UI = {
  easy: { label: 'Dễ', bloom: 'Nhận biết', color: '#059669', bg: '#ECFDF5' },
  medium: { label: 'Trung bình', bloom: 'Thông hiểu', color: '#D97706', bg: '#FFFBEB' },
  hard: { label: 'Khó', bloom: 'Vận dụng cao', color: '#DC2626', bg: '#FEF2F2' },
};

const LETTERS = ['A', 'B', 'C', 'D'];

export function mapQuestionFromApi(q) {
  const diffMeta = DIFFICULTY_TO_UI[q.difficulty] || DIFFICULTY_TO_UI.medium;
  const answers = Array.isArray(q.answers)
    ? [...q.answers].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
    : [];

  return {
    id: q.id,
    code: `Q-${String(q.id).padStart(4, '0')}`,
    subjectId: q.subject_id,
    subjectName: q.subject?.name || '',
    chapterId: q.chapter_id,
    chapter: q.chapter?.name || 'Chưa phân chương',
    chapterName: q.chapter?.name || 'Chưa phân chương',
    title: q.content,
    content: q.content,
    stem: q.content,
    type: q.type || 'single_choice',
    difficulty: q.difficulty || 'medium',
    difficultyLabel: diffMeta.label,
    bloomLevel: diffMeta.bloom,
    difficultyColor: diffMeta.color,
    difficultyBg: diffMeta.bg,
    image: q.image,
    explanation: q.explanation || '',
    solution: q.explanation || '',
    status: q.status || 'active',
    usageCount: q.exam_questions_count ?? 0,
    studentAnswersCount: q.student_answers_count ?? 0,
    correctAnswersCount: q.correct_answers_count ?? 0,
    examScore: q.exam_score ?? 1,
    examOrder: q.exam_order ?? 1,
    answers: answers.map((ans, idx) => ({
      id: ans.id,
      letter: LETTERS[idx] || String(idx + 1),
      content: ans.content,
      text: ans.content,
      isCorrect: Boolean(ans.is_correct),
      is_correct: Boolean(ans.is_correct),
      order: ans.order ?? idx + 1,
    })),
    options: answers.map((ans, idx) => ({
      id: ans.id,
      letter: LETTERS[idx] || String(idx + 1),
      text: ans.content,
      content: ans.content,
      isCorrect: Boolean(ans.is_correct),
      order: ans.order ?? idx + 1,
    })),
    createdAt: q.created_at,
    updatedAt: q.updated_at,
  };
}

export const questionService = {
  async getQuestions(params = {}) {
    const { data } = await apiClient.get('/teacher/questions', {
      params: { per_page: 50, ...params },
    });
    return data;
  },

  async getQuestionDetail(id) {
    const { data } = await apiClient.get(`/teacher/questions/${id}`);
    return data;
  },

  async createQuestion(payload) {
    const { data } = await apiClient.post('/teacher/questions', payload);
    return data;
  },

  async updateQuestion(id, payload) {
    const { data } = await apiClient.put(`/teacher/questions/${id}`, payload);
    return data;
  },

  async deleteQuestion(id) {
    const { data } = await apiClient.delete(`/teacher/questions/${id}`);
    return data;
  },

  async batchDeleteQuestions(ids) {
    const { data } = await apiClient.post('/teacher/questions/batch-delete', { ids });
    return data;
  },

  async uploadImage(file) {
    const formData = new FormData();
    formData.append('image', file);
    const { data } = await apiClient.post('/teacher/questions/upload-image', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },

  async getRandomStats(subjectId) {
    const { data } = await apiClient.get('/teacher/questions/random-stats', {
      params: { subject_id: subjectId },
    });
    return data;
  },

  async getRandomQuestions(params = {}) {
    const { data } = await apiClient.get('/teacher/questions/random', { params });
    return data;
  },

  async importExcel({ file, subjectId, chapterId = null, mode = 'append' }) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('subject_id', String(subjectId));
    if (chapterId !== null && chapterId !== undefined && chapterId !== '') {
      formData.append('chapter_id', String(chapterId));
    }
    formData.append('mode', mode);
    const { data } = await apiClient.post('/teacher/questions/import-excel', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },

  async importWord({ file, subjectId, chapterId = null, mode = 'append' }) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('subject_id', String(subjectId));
    if (chapterId !== null && chapterId !== undefined && chapterId !== '') {
      formData.append('chapter_id', String(chapterId));
    }
    formData.append('mode', mode);
    const { data } = await apiClient.post('/teacher/questions/import-word', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data;
  },

  async exportExcel(params = {}) {
    const response = await apiClient.get('/teacher/questions/export-excel', {
      params,
      responseType: 'blob',
    });
    return triggerBlobDownload(response, 'Ngan_Hang_Cau_Hoi.xlsx');
  },
};
