import axios from 'axios';

const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
  },
});

export function extractApiErrorMessage(error, fallback = 'Đã xảy ra lỗi, vui lòng thử lại.') {
  const responseData = error?.response?.data;
  if (responseData?.errors) {
    const firstFieldErrors = Object.values(responseData.errors)[0];
    if (Array.isArray(firstFieldErrors) && firstFieldErrors.length > 0) {
      return firstFieldErrors[0];
    }
  }
  return responseData?.message || error?.message || fallback;
}

export default apiClient;

