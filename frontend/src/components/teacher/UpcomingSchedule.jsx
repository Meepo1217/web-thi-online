import { IconCalendar } from '../ui/icons';

// Dữ liệu mẫu danh sách lịch sắp tới
export const UPCOMING_SCHEDULE_DATA = [];

/**
 * UpcomingSchedule - Module lịch sắp tới của giảng viên
 */
export default function UpcomingSchedule({
  events = UPCOMING_SCHEDULE_DATA,
  month = 'Tháng 11',
}) {
  return (
    <div className="upcoming-schedule-card">
      {/* Tiêu đề Module & Tháng */}
      <div className="upcoming-schedule-card__header">
        <div className="upcoming-schedule-card__title-group">
          <IconCalendar width={17} height={18} color="#0051D5" />
          <h2 className="upcoming-schedule-card__heading">Lịch sắp tới</h2>
        </div>
        <span className="upcoming-schedule-card__month">{month}</span>
      </div>

      {/* Danh sách các sự kiện */}
      <div className="upcoming-schedule-card__list">
        {events.length === 0 ? (
          <div style={{ padding: '16px 0', color: '#64748B', fontSize: '13px', textAlign: 'center' }}>
            Chưa có lịch ca thi nào.
          </div>
        ) : (
          events.map((event) => (
          <div key={event.id} className="schedule-item">
            {/* Hộp ngày: 48x48 nền #E5EEFF */}
            <div className="schedule-item__date-box">
              <span className="schedule-item__day-week">{event.dayOfWeek}</span>
              <span className="schedule-item__day-number">{event.dayNumber}</span>
            </div>

            {/* Chi tiết sự kiện */}
            <div className="schedule-item__content">
              <h4 className="schedule-item__title">{event.title}</h4>
              <span className="schedule-item__time">{event.timeRoom}</span>
              <div className="schedule-item__tag-row">
                {event.isLiveTag ? (
                  <span className="schedule-item__tag schedule-item__tag--live">
                    <span className="schedule-item__tag-dot" />
                    {event.statusTag}
                  </span>
                ) : (
                  <span className="schedule-item__tag schedule-item__tag--default">
                    {event.statusTag}
                  </span>
                )}
              </div>
            </div>
          </div>
          ))
        )}
      </div>
    </div>
  );
}
