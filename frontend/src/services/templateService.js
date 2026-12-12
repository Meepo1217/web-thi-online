import apiClient from './apiClient';

const DEFAULT_FILENAMES = {
  questions: {
    xlsx: 'Mau_Ngan_Hang_Cau_Hoi.xlsx',
    docx: 'Mau_Ngan_Hang_Cau_Hoi.docx',
  },
  exam: {
    xlsx: 'Mau_De_Thi.xlsx',
    docx: 'Mau_De_Thi.docx',
  },
};

export function extractDownloadFilename(contentDisposition, fallback) {
  if (!contentDisposition) return fallback;
  const utf8Match = contentDisposition.match(/filename\*=UTF-8''([^;]+)/i);
  if (utf8Match?.[1]) {
    try {
      return decodeURIComponent(utf8Match[1].trim());
    } catch {
      return utf8Match[1].trim();
    }
  }
  const plainMatch = contentDisposition.match(/filename="?([^";]+)"?/i);
  return plainMatch?.[1]?.trim() || fallback;
}

export function triggerBlobDownload(response, fallbackName) {
  const filename = extractDownloadFilename(
    response.headers?.['content-disposition'],
    fallbackName
  );

  const blob = new Blob([response.data], {
    type: response.headers?.['content-type'] || 'application/octet-stream',
  });

  const blobUrl = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = blobUrl;
  link.setAttribute('download', filename);
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(blobUrl);

  return filename;
}

export const templateService = {
  async downloadTemplate(type = 'questions', format = 'xlsx') {
    const normalizedType = type === 'exam' ? 'exam' : 'questions';
    const normalizedFormat = format === 'docx' ? 'docx' : 'xlsx';
    const fallbackName = DEFAULT_FILENAMES[normalizedType][normalizedFormat];

    const response = await apiClient.get(
      `/teacher/templates/${normalizedType}/${normalizedFormat}`,
      { responseType: 'blob' }
    );

    return triggerBlobDownload(response, fallbackName);
  },
};
