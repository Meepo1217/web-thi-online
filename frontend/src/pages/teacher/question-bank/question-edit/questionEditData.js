export const INITIAL_EDIT_QUESTION = {
  code: '',
  version: 'v1.0',
  lastUpdated: '',
  autoSaveTime: '',
  statusBadge: 'ĐANG CHỈNH SỬA',
  format: 'single-choice',
  stem: '',
  attachment: null,
  options: [
    { id: 'opt-a', letter: 'A', text: '', isCorrect: true },
    { id: 'opt-b', letter: 'B', text: '', isCorrect: false },
    { id: 'opt-c', letter: 'C', text: '', isCorrect: false },
    { id: 'opt-d', letter: 'D', text: '', isCorrect: false },
  ],
  explanation: '',
  taxonomy: {
    subject: '',
    subjectName: '',
    grade: '',
    chapter: '',
    bloom: 'thong-hieu',
    scoreWeight: '1',
  },
  tags: [],
  approvalStatus: {
    status: 'approved',
    title: 'Đang hoạt động',
    subtitle: 'Trắc nghiệm 4 đáp án (chọn 1 đáp án đúng)',
  },
  insights: {
    difficulty: '0%',
    discrimination: '0',
    discriminationRating: '',
  },
  author: 'Giảng viên',
  hashId: '',
};

export const FORMAT_OPTIONS = [
  { id: 'single-choice', label: 'Trắc nghiệm 4 đáp án', iconType: 'radio' },
];

export const BLOOM_LEVELS = [
  { id: 'nhan-biet', label: 'Nhận biết (Dễ)' },
  { id: 'thong-hieu', label: 'Thông hiểu (Trung bình)' },
  { id: 'van-dung-cao', label: 'Vận dụng cao (Khó)' },
];
