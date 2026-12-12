/**
 * questionCreateData.js
 * Dữ liệu mặc định và mức độ câu hỏi cho màn hình Thêm câu hỏi mới
 */

export const INITIAL_CREATE_QUESTION = {
  stem: '',
  image: null,
  imageUrl: null,
  imageName: '',
  imageSize: '',
  options: [
    { id: 'opt_a', letter: 'A', text: '', isCorrect: true },
    { id: 'opt_b', letter: 'B', text: '', isCorrect: false },
    { id: 'opt_c', letter: 'C', text: '', isCorrect: false },
    { id: 'opt_d', letter: 'D', text: '', isCorrect: false },
  ],
  solution: '',
  taxonomy: {
    subjectId: '',
    chapterId: '',
    difficulty: 'easy', // 'easy' | 'medium' | 'hard'
  },
};

export const DIFFICULTY_LEVELS = [
  { id: 'easy', label: 'Dễ (Nhận biết)' },
  { id: 'medium', label: 'Trung bình (Thông hiểu)' },
  { id: 'hard', label: 'Khó (Vận dụng)' },
];

export const BLOOM_LEVELS = DIFFICULTY_LEVELS;
