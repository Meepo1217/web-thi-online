import { adminHttpClient as apiClient } from './apiClient';

const ROLE_TO_VI = {
  'super-admin': 'Quản trị viên',
  admin: 'Quản trị viên',
  teacher: 'Giảng viên',
  student: 'Thí sinh',
};

const ROLE_LABELS = {
  'super-admin': 'SUPER ADMIN',
  admin: 'QUẢN TRỊ VIÊN',
  teacher: 'GIẢNG VIÊN',
  student: 'SINH VIÊN',
};

export function formatDateTimeVi(isoString) {
  if (!isoString) {
    return '—';
  }
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) {
    return isoString;
  }
  return date.toLocaleString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
}

export function formatDateVi(isoString) {
  if (!isoString) {
    return '—';
  }
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) {
    return isoString;
  }
  return date.toLocaleDateString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  });
}

export function getAvatarClass(user) {
  if (user.status === 'banned') {
    return 'banned-avatar-bg';
  }
  if (user.status === 'pending') {
    return 'pending-avatar-bg';
  }
  if (user.role === 'super-admin' || user.role === 'admin') {
    return 'admin-avatar-bg';
  }
  if (user.role === 'teacher') {
    return 'teacher-avatar-bg';
  }
  return 'student-avatar-1';
}

export function formatUserForUI(apiUser) {
  if (!apiUser) {
    return null;
  }
  const role = apiUser.role || 'student';
  const displayName = apiUser.name || apiUser.fullname || apiUser.email?.split('@')[0] || `User #${apiUser.id}`;
  return {
    ...apiUser,
    id: apiUser.id,
    name: displayName,
    fullname: displayName,
    classRoom: apiUser.classRoom ?? apiUser.class_room ?? '',
    role,
    roleVi: ROLE_TO_VI[role] || 'Thí sinh',
    roleLabel: apiUser.role_label || ROLE_LABELS[role] || 'SINH VIÊN',
    gender: apiUser.gender || 'Nam',
    status: apiUser.status || 'active',
    verified: Boolean(apiUser.verified ?? apiUser.email_verified_at),
    initials: apiUser.initials || 'U',
    avatarClass: getAvatarClass(apiUser),
    createdAt: formatDateVi(apiUser.created_at),
    createdAtFull: formatDateTimeVi(apiUser.created_at),
    updatedAtFull: formatDateTimeVi(apiUser.updated_at),
  };
}

function buildUserPayload(data, avatarFile = null, isUpdate = false) {
  if (avatarFile) {
    const formData = new FormData();
    Object.entries(data).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        formData.append(key, value);
      }
    });
    formData.append('avatar', avatarFile);
    if (isUpdate) {
      formData.append('_method', 'PUT');
    }
    return { body: formData, isMultipart: true };
  }

  const clean = {};
  Object.entries(data).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      clean[key] = value;
    }
  });
  return { body: clean, isMultipart: false };
}

export const userService = {
  async getUsers(params = {}) {
    const response = await apiClient.get('/admin/users', { params });
    const rawList = response.data?.data || [];
    return {
      users: rawList.map(formatUserForUI),
      meta: response.data?.meta || {
        current_page: 1,
        last_page: 1,
        per_page: 10,
        total: rawList.length,
      },
      kpi: response.data?.kpi || {
        total: rawList.length,
        active: 0,
        banned: 0,
        pending: 0,
      },
    };
  },

  async getUser(id) {
    const response = await apiClient.get(`/admin/users/${id}`);
    return formatUserForUI(response.data?.data);
  },

  async createUser(data, avatarFile = null) {
    const { body } = buildUserPayload(data, avatarFile, false);
    const response = await apiClient.post('/admin/users', body);
    return formatUserForUI(response.data?.data);
  },

  async updateUser(id, data, avatarFile = null) {
    const { body, isMultipart } = buildUserPayload(data, avatarFile, true);
    const response = isMultipart
      ? await apiClient.post(`/admin/users/${id}`, body)
      : await apiClient.put(`/admin/users/${id}`, body);
    return formatUserForUI(response.data?.data);
  },

  async toggleUserStatus(id, status = null) {
    const payload = status ? { status } : {};
    const response = await apiClient.patch(`/admin/users/${id}/status`, payload);
    return formatUserForUI(response.data?.data);
  },

  async deleteUser(id) {
    const response = await apiClient.delete(`/admin/users/${id}`);
    return response.data;
  },

  async bulkAction(ids, action) {
    const response = await apiClient.post('/admin/users/bulk', { ids, action });
    return response.data;
  },
};

