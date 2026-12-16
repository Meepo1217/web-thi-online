/**
 * adminNavItems.js
 * Cấu hình danh mục điều hướng cho Cổng Quản trị viên (Admin Portal)
 * Chuẩn Figma Auto Layout với 8 chức năng quản trị cốt lõi
 */

export const adminNavGroups = [
  {
    title: 'TỔNG QUAN HỆ THỐNG',
    items: [
      {
        label: 'Thống kê',
        path: '/admin/dashboard',
        iconName: 'chart',
        end: true,
      },
      {
        label: 'Quản lý người dùng',
        path: '/admin/users',
        iconName: 'users',
      },
      {
        label: 'Quản lý thông báo',
        path: '/admin/notifications',
        iconName: 'notifications',
      },
    ],
  },
  {
    title: 'QUẢN LÝ KHẢO THÍ',
    items: [
      {
        label: 'Quản lý đề thi',
        path: '/admin/exams',
        iconName: 'exams',
      },
      {
        label: 'Ngân hàng câu hỏi',
        path: '/admin/questions',
        iconName: 'questions',
      },
      {
        label: 'Ngân hàng câu hỏi theo môn',
        path: '/admin/subjects',
        iconName: 'subjects',
      },
    ],
  },
  {
    title: 'VẬN HÀNH & BẢO TRÌ',
    items: [
      {
        label: 'Lịch sử hệ thống',
        path: '/admin/logs',
        iconName: 'logs',
      },
      {
        label: 'Cấu hình hệ thống',
        path: '/admin/settings',
        iconName: 'settings',
      },
      {
        label: 'Trợ giúp & Hỗ trợ',
        path: '/admin/help',
        iconName: 'help',
      },
    ],
  },
];

