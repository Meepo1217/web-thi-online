export const EXAM_SUBJECT_INFO = {
  id: '',
  code: '',
  name: 'Quản lý đề thi',
  chapterTitle: 'Danh sách đề thi',
  totalExams: 0,
  syncStatus: 'ĐÃ ĐỒNG BỘ SUPABASE',
  description: 'Kho đề thi trắc nghiệm đồng bộ trực tiếp từ cơ sở dữ liệu.',
};

export const EXAM_FILTER_OPTIONS = {
  levels: [
    { value: 'all', label: 'Trạng thái đề thi' },
    { value: 'van-dung', label: 'Đã xuất bản' },
    { value: 'thong-hieu', label: 'Bản nháp' },
    { value: 'nhan-biet', label: 'Lưu trữ' },
  ],
};

export const INITIAL_EXAMS = [];
