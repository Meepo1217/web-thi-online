import React from 'react';
import { Link } from 'react-router-dom';
import { IconFolder } from '../../../../components/ui/icons';
import { usePortalPrefix } from '../../../../utils/portalPath';

/**
 * SubjectBreadcrumb
 * Thanh điều hướng chuẩn: Ngân hàng câu hỏi / Tên môn học (hoặc Quản lý đề thi / Tên môn học)
 */
export default function SubjectBreadcrumb({
  subjectTitle,
  statusTag,
  rootLabel = 'Ngân hàng câu hỏi',
  rootPath,
}) {
  const portalPrefix = usePortalPrefix();
  const resolvedRootPath = rootPath || `${portalPrefix}/questions`;

  return (
    <div className="sc-breadcrumb-row">
      <nav className="sc-breadcrumb-nav" aria-label="Breadcrumb">
        <Link to={resolvedRootPath} className="sc-breadcrumb-link" title={`Quay về ${rootLabel}`}>
          <IconFolder width={14} height={12} color="#6C757D" />
          <span>{rootLabel}</span>
        </Link>

        <span className="sc-breadcrumb-sep">/</span>

        <span className="sc-breadcrumb-current">{subjectTitle || 'Chi tiết môn học'}</span>
      </nav>

      {statusTag && (
        <div className="sc-status-tag">
          <span>{statusTag}</span>
        </div>
      )}
    </div>
  );
}
