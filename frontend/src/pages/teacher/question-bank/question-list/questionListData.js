export const SUBJECT_INFO = {
  id: '',
  code: '',
  name: 'Ngân hàng câu hỏi',
  totalQuestions: 0,
  syncStatus: 'ĐÃ ĐỒNG BỘ SUPABASE',
  description: 'Kho câu hỏi trắc nghiệm 4 lựa chọn đồng bộ trực tiếp từ cơ sở dữ liệu.',
};

export const FILTER_OPTIONS = {
  chapters: [
    { value: 'all', label: 'Tất cả các chương' },
  ],
  bloomLevels: [
    { value: 'all', label: 'Mức độ' },
    { value: 'nhan-biet', label: 'Nhận biết (Dễ)' },
    { value: 'thong-hieu', label: 'Thông hiểu (TB)' },
    { value: 'van-dung-cao', label: 'Vận dụng cao (Khó)' },
  ],
  formats: [
    { value: 'all', label: 'Định dạng câu hỏi' },
    { value: 'mcq-4', label: 'Trắc nghiệm 4 lựa chọn' },
  ],
};

export const INITIAL_QUESTIONS = [];
