const API_BASE_URL = (
  import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8001/api'
).replace(/\/+$/, '');

export const TOKEN_STORAGE_KEY = 'eduquiz_auth_token';

/**
 * Đọc Bearer Token đã lưu từ localStorage.
 */
export function getStoredToken() {
  try {
    return localStorage.getItem(TOKEN_STORAGE_KEY);
  } catch {
    return null;
  }
}

/**
 * Lưu Bearer Token vào localStorage.
 */
export function setStoredToken(token) {
  try {
    if (token) {
      localStorage.setItem(TOKEN_STORAGE_KEY, token);
    } else {
      localStorage.removeItem(TOKEN_STORAGE_KEY);
    }
  } catch (err) {
    console.error('Không thể lưu token vào localStorage:', err);
  }
}

/**
 * Lỗi chuẩn hóa trả về từ Backend Laravel API.
 */
export class ApiError extends Error {
  constructor(message, { status = 0, errors = null, data = null } = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
    this.data = data;
  }
}

function extractErrorMessage(data, status) {
  if (data?.errors && typeof data.errors === 'object') {
    const firstMessages = Object.values(data.errors).flat();
    if (firstMessages.length > 0 && typeof firstMessages[0] === 'string') {
      return firstMessages[0];
    }
  }

  if (typeof data?.message === 'string' && data.message.trim() !== '') {
    return data.message;
  }

  if (status === 429) {
    return 'Bạn đã thử quá nhiều lần. Vui lòng đợi ít phút rồi thử lại.';
  }

  if (status === 401) {
    return 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.';
  }

  return `Yêu cầu thất bại (HTTP ${status || 'Network Error'}).`;
}

const inFlightGetRequests = new Map();

/**
 * Gửi HTTP request tới Laravel API và tự động đính kèm Bearer Token nếu có.
 */
async function request(path, { method = 'GET', body, headers = {}, token } = {}) {
  const cleanPath = path.startsWith('/') ? path : `/${path}`;
  const url = `${API_BASE_URL}${cleanPath}`;
  const activeToken = token ?? getStoredToken();
  const normalizedMethod = String(method || 'GET').toUpperCase();
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
  const dedupeKey =
    normalizedMethod === 'GET' && body === undefined ? `${url}::${activeToken || ''}` : null;

  if (dedupeKey && inFlightGetRequests.has(dedupeKey)) {
    return inFlightGetRequests.get(dedupeKey);
  }

  const execute = async () => {
    const requestHeaders = {
      Accept: 'application/json',
      ...headers,
    };

    if (body !== undefined && !isFormData) {
      requestHeaders['Content-Type'] = 'application/json';
    }

    if (activeToken) {
      requestHeaders.Authorization = `Bearer ${activeToken}`;
    }

    let response;
    try {
      response = await fetch(url, {
        method: normalizedMethod,
        headers: requestHeaders,
        body: body !== undefined ? (isFormData ? body : JSON.stringify(body)) : undefined,
      });
    } catch {
      throw new ApiError(
        'Không thể kết nối tới máy chủ Backend. Hãy kiểm tra xem server Laravel đã chạy chưa.',
        { status: 0 }
      );
    }

    const data = await response.json().catch(() => null);

    if (!response.ok) {
      throw new ApiError(extractErrorMessage(data, response.status), {
        status: response.status,
        errors: data?.errors || null,
        data,
      });
    }

    return data;
  };

  if (!dedupeKey) {
    return execute();
  }

  const inFlightPromise = execute().finally(() => {
    inFlightGetRequests.delete(dedupeKey);
  });
  inFlightGetRequests.set(dedupeKey, inFlightPromise);

  return inFlightPromise;
}

export const apiClient = {
  get: (path, options = {}) => request(path, { ...options, method: 'GET' }),
  post: (path, body, options = {}) => request(path, { ...options, method: 'POST', body }),
  put: (path, body, options = {}) => request(path, { ...options, method: 'PUT', body }),
  patch: (path, body, options = {}) => request(path, { ...options, method: 'PATCH', body }),
  delete: (path, options = {}) => request(path, { ...options, method: 'DELETE' }),
};

export const studentAuthApi = {
  register: ({ name, email, studentCode, password, passwordConfirmation }) =>
    apiClient.post('/auth/register', {
      name,
      email,
      student_code: studentCode,
      password,
      password_confirmation: passwordConfirmation,
    }),

  login: ({ identifier, password }) =>
    apiClient.post('/auth/login', {
      identifier,
      password,
    }),

  me: () => apiClient.get('/auth/me'),

  logout: () => apiClient.post('/auth/logout'),
};

export const studentProfileApi = {
  show: () => apiClient.get('/student/profile'),

  update: ({ name, phone, dateOfBirth, gender }) => {
    const trimmedPhone = typeof phone === 'string' ? phone.trim() : '';

    return apiClient.put('/student/profile', {
      name: typeof name === 'string' ? name.trim() : '',
      phone: trimmedPhone || null,
      date_of_birth: dateOfBirth || null,
      gender: gender || null,
    });
  },

  updatePassword: ({ currentPassword, password, passwordConfirmation }) =>
    apiClient.put('/student/profile/password', {
      current_password: currentPassword,
      password,
      password_confirmation: passwordConfirmation,
    }),

  updateAvatar: (file) => {
    const formData = new FormData();
    formData.append('avatar', file);
    return apiClient.post('/student/profile/avatar', formData);
  },
};

export const studentExamApi = {
  list: ({ search, filter, availability, page, perPage } = {}) => {
    const params = new URLSearchParams();

    if (search && search.trim() !== '') params.set('search', search.trim());
    if (filter && filter !== 'all') params.set('filter', filter);
    if (availability && availability !== 'all') params.set('availability', availability);
    if (page) params.set('page', String(page));
    if (perPage) params.set('per_page', String(perPage));

    const queryString = params.toString();
    return apiClient.get(`/student/exams${queryString ? `?${queryString}` : ''}`);
  },

  show: (examId) => apiClient.get(`/student/exams/${examId}`),

  start: (examId, { accessCode } = {}) =>
    apiClient.post(
      `/student/exams/${examId}/start`,
      accessCode ? { access_code: accessCode } : {}
    ),

  getAttempt: (attemptId) => apiClient.get(`/exam-attempts/${attemptId}`),

  saveAnswer: ({ attemptId, questionId, optionId }) =>
    apiClient.post('/answers', {
      attempt_id: attemptId ?? null,
      question_id: questionId,
      option_id: optionId ?? null,
    }),

  bookmarkQuestion: ({ attemptId, questionId, isFlagged }) => {
    const payload = {
      attempt_id: attemptId ?? null,
      question_id: questionId,
    };

    if (typeof isFlagged === 'boolean') {
      payload.is_flagged = isFlagged;
    }

    return apiClient.post('/questions/bookmark', payload);
  },

  submitAttempt: (attemptId, { forceSubmit = false, answers = [] } = {}) => {
    const payload = {
      force_submit: Boolean(forceSubmit),
    };

    if (Array.isArray(answers) && answers.length > 0) {
      payload.answers = answers;
    }

    return apiClient.post(`/exam-attempts/${attemptId}/submit`, payload);
  },
};

export const studentResultApi = {
  list: ({ search, mode, scoreRange, fromDate, page, perPage } = {}) => {
    const params = new URLSearchParams();

    if (search && search.trim() !== '') params.set('search', search.trim());
    if (mode && mode !== 'all') params.set('mode', mode);
    if (scoreRange && scoreRange !== 'all') params.set('score_range', scoreRange);
    if (fromDate && fromDate.trim() !== '') params.set('from_date', fromDate.trim());
    if (page) params.set('page', String(page));
    if (perPage) params.set('per_page', String(perPage));

    const queryString = params.toString();
    return apiClient.get(`/student/results${queryString ? `?${queryString}` : ''}`);
  },

  show: (resultId) => apiClient.get(`/student/results/${resultId}`),
};

export default apiClient;

