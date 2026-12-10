import { IconVideo } from '../ui/icons';

export const LIVE_EXAM_DATA = null;

/**
 * LiveExamMonitor - Module giám sát ca thi đang diễn ra trực tiếp
 */
export default function LiveExamMonitor({ data = null, onEnterRoom }) {
  if (!data) {
    return (
      <div className="live-monitor-card">
        <div className="live-monitor-card__header">
          <div className="live-monitor-card__title-group">
            <h2 className="live-monitor-card__heading">Ca thi đang diễn ra</h2>
          </div>
          <span className="live-monitor-card__badge">Trực tuyến</span>
        </div>
        <div style={{ padding: '24px', textAlign: 'center', color: '#64748B', fontSize: '14px' }}>
          Hiện không có ca thi nào đang diễn ra trực tiếp.
        </div>
      </div>
    );
  }

  return (
    <div className="live-monitor-card">
      <div className="live-monitor-card__header">
        <div className="live-monitor-card__title-group">
          <div className="live-monitor-card__pulse-dot">
            <span className="live-monitor-card__pulse-ring" />
            <span className="live-monitor-card__pulse-core" />
          </div>
          <h2 className="live-monitor-card__heading">Ca thi đang diễn ra</h2>
        </div>
        <span className="live-monitor-card__badge">{data.examCode}</span>
      </div>

      <div className="live-monitor-card__canvas">
        <div className="live-monitor-card__canvas-left">
          <span className="live-monitor-card__category">{data.categoryTag}</span>
          <h3 className="live-monitor-card__exam-title">{data.title}</h3>
          <p className="live-monitor-card__meta">{data.details}</p>
        </div>

        <div className="live-monitor-card__metrics">
          <div className="live-monitor-card__metric-col">
            <span className="live-monitor-card__metric-label">Thí sinh</span>
            <span className="live-monitor-card__metric-val">{data.studentsTotal}</span>
          </div>

          <div className="live-monitor-card__metric-col">
            <span className="live-monitor-card__metric-label">Vi phạm</span>
            <span className="live-monitor-card__metric-val live-monitor-card__metric-val--timer">
              {data.timeRemaining}
            </span>
          </div>

          <div className="live-monitor-card__metric-col">
            <span className="live-monitor-card__metric-label">Trạng thái</span>
            <span className="live-monitor-card__metric-val">{data.submittedCount}</span>
          </div>
        </div>
      </div>

      <div className="live-monitor-card__controls-row">
        <div className="live-monitor-card__progress-wrap">
          <div className="live-monitor-card__progress-track">
            <div
              className="live-monitor-card__progress-bar"
              style={{ width: `${data.progressPercent}%` }}
            />
          </div>
          <span className="live-monitor-card__progress-text">{data.progressLabel}</span>
        </div>

        <div className="live-monitor-card__actions">
          <button type="button" className="live-btn live-btn--primary" onClick={onEnterRoom}>
            <IconVideo width={14} height={11} color="#FFFFFF" />
            <span>Vào giám thị trực tiếp</span>
          </button>
        </div>
      </div>
    </div>
  );
}
