import React, { useState, useEffect, useRef, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { antiCheatService } from '../../services/antiCheatService';
import './anti-cheat-shield.css';

const COOLDOWN_MS = 5000;
const IGNORE_BLUR_AFTER_RESUME_MS = 800;
const CLIPBOARD_BLOCKED_TEXT = 'Chức năng chụp màn hình / sao chép đề thi đã bị vô hiệu hóa trong quá trình làm bài.';

const VIOLATION_REASON_LABELS = {
  screenshot_attempt: 'Phát hiện thao tác chụp màn hình / tổ hợp phím cấm',
  tab_switch: 'Phát hiện chuyển tab hoặc chuyển sang ứng dụng khác',
  window_blur: 'Phát hiện rời khỏi màn hình thi / mở công cụ chụp ảnh',
  exit_fullscreen: 'Phát hiện thoát chế độ toàn màn hình',
  copy_paste: 'Phát hiện chuột phải hoặc sao chép nội dung đề thi',
  devtools_open: 'Phát hiện mở công cụ nhà phát triển (F12 / DevTools)',
};

function computeLocalPenaltyPercent(penaltyMode, violationCount, maxViolations) {
  if (violationCount <= 0) return 0;
  if (penaltyMode === 'none') return 0;
  if (penaltyMode === 'zero_any') return 100;
  if (penaltyMode === 'zero_on_limit') {
    return maxViolations > 0 && violationCount >= maxViolations ? 100 : 0;
  }
  if (penaltyMode === 'proportional' && maxViolations > 0) {
    return Math.min(100, Math.round((violationCount / maxViolations) * 10000) / 100);
  }
  return 0;
}

/**
 * AntiCheatShield
 * Tham khảo trực tiếp cơ chế của Moodle local_antishot:
 * - Bắt phím chụp màn hình (PrintScreen, Win/Meta + Shift + S, Ctrl+Shift, Ctrl+P/S/U, F12)
 * - Bắt sự kiện chuyển tab (visibilitychange), rời cửa sổ (blur), Alt+Tab, chuột phải, copy/paste, thoát fullscreen
 * - Bật màn hình đen che toàn bộ đề thi trong 0ms (body.antishot-shield-active) + xóa clipboard
 * - Cộng +1 lần vi phạm (có cooldown 5s chống đếm đúp), ghi log về Laravel API (/student/results/{id}/violations)
 * - Chạm ngưỡng maxViolations -> khóa màn hình thi & kích hoạt tự động nộp bài
 * - Watermark định danh thí sinh có MutationObserver chống xóa bằng DevTools
 */
export default function AntiCheatShield({
  enabled = true,
  examResultId = null,
  maxViolations = 5,
  initialViolations = 0,
  penaltyMode = 'proportional', // 'none' | 'proportional' | 'zero_on_limit' | 'zero_any'
  autoSubmitOnViolation = true,
  fullScreenLock = false,
  watermark = true,
  studentLabel = 'Thí sinh dự thi',
  onViolationChange,
  onForceLocked,
}) {
  const [shieldActive, setShieldActive] = useState(
    () => maxViolations > 0 && initialViolations >= maxViolations
  );
  const [violations, setViolations] = useState(initialViolations);
  const [penaltyPercent, setPenaltyPercent] = useState(() =>
    computeLocalPenaltyPercent(penaltyMode, initialViolations, maxViolations)
  );
  const [isLocked, setIsLocked] = useState(
    () => maxViolations > 0 && initialViolations >= maxViolations
  );
  const [lastReason, setLastReason] = useState('');
  const [violationLogs, setViolationLogs] = useState([]);

  const violationsRef = useRef(violations);
  const isLockedRef = useRef(isLocked);
  const lastViolationTimeRef = useRef(0);
  const ignoreBlurUntilRef = useRef(0);

  useEffect(() => {
    violationsRef.current = violations;
  }, [violations]);

  useEffect(() => {
    isLockedRef.current = isLocked;
  }, [isLocked]);

  // Kích hoạt lớp bảo vệ chọn text & đồng bộ class màn chắn đen trên body
  useEffect(() => {
    if (!enabled) {
      document.body.classList.remove('antishot-protected', 'antishot-shield-active');
      return undefined;
    }

    document.body.classList.add('antishot-protected');
    if (shieldActive || isLocked) {
      document.body.classList.add('antishot-shield-active');
    } else {
      document.body.classList.remove('antishot-shield-active');
    }

    return () => {
      document.body.classList.remove('antishot-protected', 'antishot-shield-active');
    };
  }, [enabled, shieldActive, isLocked]);

  // Watermark định danh thí sinh có MutationObserver chống xóa (giống antishot.js)
  useEffect(() => {
    if (!enabled || !watermark) return undefined;

    const LAYER_ID = 'antishot-watermark-layer';

    const createWatermark = () => {
      if (document.getElementById(LAYER_ID)) return;

      const canvas = document.createElement('canvas');
      canvas.width = 440;
      canvas.height = 220;
      const ctx = canvas.getContext('2d');
      if (!ctx) return;

      ctx.rotate((-22 * Math.PI) / 180);
      ctx.font = '14px sans-serif';
      ctx.fillStyle = 'rgba(100, 116, 139, 0.16)';
      ctx.fillText(studentLabel, 12, 130);
      ctx.fillText(new Date().toLocaleString('vi-VN'), 12, 152);

      const wm = document.createElement('div');
      wm.id = LAYER_ID;
      wm.setAttribute(
        'style',
        [
          'position: fixed !important',
          'inset: 0 !important',
          'pointer-events: none !important',
          'z-index: 2147483640 !important',
          'background-repeat: repeat !important',
          `background-image: url(${canvas.toDataURL('image/png')}) !important`,
        ].join(';')
      );
      document.body.appendChild(wm);
    };

    createWatermark();

    const observer = new MutationObserver(() => {
      if (!document.getElementById(LAYER_ID)) {
        createWatermark();
      }
    });
    observer.observe(document.body, { childList: true, subtree: true, attributes: true });

    return () => {
      observer.disconnect();
      document.getElementById(LAYER_ID)?.remove();
    };
  }, [enabled, watermark, studentLabel]);

  // Hàm kích hoạt màn hình đen 0ms + đếm +1 vi phạm + gửi log về Backend
  const triggerShield = useCallback(
    (violationType, detailText = '') => {
      if (!enabled) return;

      const now = Date.now();
      if (now < ignoreBlurUntilRef.current && !isLockedRef.current) {
        return;
      }

      // 1. Che đen tức thì trong 0ms trực tiếp trên DOM trước khi React re-render
      document.body.classList.add('antishot-shield-active');
      setShieldActive(true);
      setLastReason(
        detailText || VIOLATION_REASON_LABELS[violationType] || 'Phát hiện hành vi bất thường'
      );

      // Ghi đè clipboard để vô hiệu hóa ảnh vừa bấm PrintScreen
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(CLIPBOARD_BLOCKED_TEXT).catch(() => {});
      }

      // 2. Cooldown chống đếm trùng (VD: Win+Shift+S bắn cả keydown Meta + blur cùng lúc)
      if (now - lastViolationTimeRef.current < COOLDOWN_MS || isLockedRef.current) {
        return;
      }

      lastViolationTimeRef.current = now;
      const nextCount = violationsRef.current + 1;
      const nextPenalty = computeLocalPenaltyPercent(penaltyMode, nextCount, maxViolations);
      const reachedLimit =
        maxViolations > 0 && nextCount >= maxViolations && autoSubmitOnViolation;

      violationsRef.current = nextCount;
      setViolations(nextCount);
      setPenaltyPercent(nextPenalty);
      setViolationLogs((prev) => [
        {
          type: violationType,
          detail: detailText || VIOLATION_REASON_LABELS[violationType] || violationType,
          time: new Date().toLocaleTimeString('vi-VN'),
        },
        ...prev.slice(0, 9),
      ]);

      if (reachedLimit) {
        isLockedRef.current = true;
        setIsLocked(true);
      }

      onViolationChange?.({
        count: nextCount,
        maxViolations,
        penaltyPercent: nextPenalty,
        type: violationType,
        detail: detailText,
        isLocked: reachedLimit,
      });

      // 3. Gửi log thật về Backend nếu có examResultId
      if (examResultId) {
        antiCheatService
          .recordViolation(examResultId, {
            type: violationType,
            detail: detailText || VIOLATION_REASON_LABELS[violationType] || violationType,
          })
          .then((res) => {
            const serverData = res?.data;
            if (!serverData) return;

            const syncedCount = Math.max(nextCount, Number(serverData.violation_count ?? nextCount));
            const syncedPenalty = Number(serverData.estimated_penalty_percent ?? nextPenalty);
            const serverLocked =
              Boolean(serverData.force_submitted) ||
              (maxViolations > 0 && syncedCount >= maxViolations && autoSubmitOnViolation);

            violationsRef.current = syncedCount;
            setViolations(syncedCount);
            setPenaltyPercent(syncedPenalty);

            if (serverLocked) {
              isLockedRef.current = true;
              setIsLocked(true);
              document.body.classList.add('antishot-shield-active');
              setShieldActive(true);
            }

            onViolationChange?.({
              count: syncedCount,
              maxViolations,
              penaltyPercent: syncedPenalty,
              type: violationType,
              detail: detailText,
              isLocked: serverLocked,
              serverResult: serverData.result || null,
            });
          })
          .catch(() => {
            // Giữ trạng thái phòng vệ local ngay cả khi mất mạng tạm thời
          });
      }
    },
    [
      enabled,
      examResultId,
      maxViolations,
      penaltyMode,
      autoSubmitOnViolation,
      onViolationChange,
    ]
  );

  // Đăng ký toàn bộ sự kiện bắt chụp màn hình, chuyển tab, rời cửa sổ, chuột phải, copy/paste
  useEffect(() => {
    if (!enabled) return undefined;

    const handleKeyEvent = (e) => {
      const key = (e.key || '').toLowerCase();
      let type = '';
      let detail = '';

      if (e.key === 'PrintScreen' || e.keyCode === 44 || key === 'printscreen') {
        type = 'screenshot_attempt';
        detail = 'Nhấn phím PrintScreen để chụp màn hình';
      } else if (e.key === 'F12') {
        type = 'devtools_open';
        detail = 'Nhấn phím F12 mở công cụ nhà phát triển';
      } else if (e.key === 'Meta' || e.metaKey) {
        type = 'screenshot_attempt';
        detail = 'Nhấn phím Windows / tổ hợp chụp màn hình (Win + Shift + S)';
      } else if (e.key === 'Alt' || e.altKey) {
        type = 'tab_switch';
        detail = 'Nhấn phím Alt để chuyển cửa sổ / ứng dụng';
      } else if (e.ctrlKey && e.shiftKey) {
        type = 'screenshot_attempt';
        detail = 'Nhấn tổ hợp Ctrl + Shift (chụp màn hình / DevTools)';
      } else if (e.ctrlKey && ['p', 's', 'u'].includes(key)) {
        type = 'screenshot_attempt';
        detail = `Nhấn tổ hợp phím cấm Ctrl + ${key.toUpperCase()}`;
      } else if (e.ctrlKey && ['c', 'v', 'x'].includes(key)) {
        type = 'copy_paste';
        detail = `Nhấn tổ hợp sao chép/dán Ctrl + ${key.toUpperCase()}`;
      }

      if (type !== '') {
        document.body.classList.add('antishot-shield-active');
        e.preventDefault();
        e.stopPropagation();
        triggerShield(type, detail);
      }
    };

    const handleContextMenu = (e) => {
      e.preventDefault();
      triggerShield('copy_paste', 'Nhấp chuột phải trong phòng thi');
    };

    const handleCopyOrPaste = (e) => {
      e.preventDefault();
      triggerShield('copy_paste', 'Thao tác sao chép / dán nội dung đề thi');
    };

    const handleBlur = () => {
      if (Date.now() < ignoreBlurUntilRef.current) return;
      const active = document.activeElement;
      if (active && active.tagName === 'IFRAME') return;

      document.body.classList.add('antishot-shield-active');
      triggerShield('window_blur', 'Rời tiêu điểm cửa sổ thi / mở công cụ chụp ảnh màn hình');
    };

    const handleVisibilityChange = () => {
      if (document.hidden) {
        document.body.classList.add('antishot-shield-active');
        triggerShield('tab_switch', 'Chuyển sang tab trình duyệt khác hoặc ẩn cửa sổ thi');
      }
    };

    const handleFullscreenChange = () => {
      if (fullScreenLock && !document.fullscreenElement) {
        document.body.classList.add('antishot-shield-active');
        triggerShield('exit_fullscreen', 'Thoát khỏi chế độ toàn màn hình bắt buộc');
      }
    };

    window.addEventListener('keydown', handleKeyEvent, true);
    window.addEventListener('keyup', handleKeyEvent, true);
    document.addEventListener('contextmenu', handleContextMenu, true);
    document.addEventListener('copy', handleCopyOrPaste, true);
    document.addEventListener('cut', handleCopyOrPaste, true);
    document.addEventListener('paste', handleCopyOrPaste, true);
    window.addEventListener('blur', handleBlur, true);
    document.addEventListener('visibilitychange', handleVisibilityChange, true);
    document.addEventListener('fullscreenchange', handleFullscreenChange, true);

    return () => {
      window.removeEventListener('keydown', handleKeyEvent, true);
      window.removeEventListener('keyup', handleKeyEvent, true);
      document.removeEventListener('contextmenu', handleContextMenu, true);
      document.removeEventListener('copy', handleCopyOrPaste, true);
      document.removeEventListener('cut', handleCopyOrPaste, true);
      document.removeEventListener('paste', handleCopyOrPaste, true);
      window.removeEventListener('blur', handleBlur, true);
      document.removeEventListener('visibilitychange', handleVisibilityChange, true);
      document.removeEventListener('fullscreenchange', handleFullscreenChange, true);
    };
  }, [enabled, fullScreenLock, triggerShield]);

  // Nút "Tiếp tục làm bài" khi chưa bị khóa
  const handleResumeExam = () => {
    if (isLockedRef.current) return;
    ignoreBlurUntilRef.current = Date.now() + IGNORE_BLUR_AFTER_RESUME_MS;
    document.body.classList.remove('antishot-shield-active');
    setShieldActive(false);

    if (fullScreenLock && !document.fullscreenElement && document.documentElement.requestFullscreen) {
      document.documentElement.requestFullscreen().catch(() => {});
    }
    window.focus();
  };

  if (!enabled || (!shieldActive && !isLocked)) {
    return null;
  }

  return createPortal(
    <div id="antishot-warning-overlay" className="antishot-warning-overlay" role="alertdialog" aria-modal="true">
      {isLocked ? (
        <div className="antishot-card antishot-card--locked">
          <div className="antishot-card-icon">🚫</div>
          <h2 className="antishot-card-title--locked">BÀI THI ĐÃ BỊ KHÓA DO VI PHẠM QUY CHẾ</h2>
          <p className="antishot-card-desc">
            Bạn đã vi phạm quy chế phòng thi quá số lần cho phép (
            <strong>
              {violations}/{maxViolations} lần
            </strong>
            ). Toàn bộ đề thi đã được ẩn và hệ thống đã ghi nhận nhật ký vi phạm.
          </p>
          <div className="antishot-locked-notice">
            {penaltyPercent > 0
              ? `Mức xử phạt áp dụng theo quy chế ca thi: trừ ${penaltyPercent}% điểm. Bài làm sẽ được tự động thu lại.`
              : 'Bài làm của bạn đã được tự động khóa và gửi về hệ thống chấm thi.'}
          </div>
          <button
            type="button"
            className="antishot-locked-btn"
            onClick={() => {
              document.body.classList.remove('antishot-shield-active', 'antishot-protected');
              onForceLocked?.({ violations, penaltyPercent, logs: violationLogs });
            }}
          >
            Xem kết quả / Rời phòng thi
          </button>
        </div>
      ) : (
        <div className="antishot-card antishot-card--warning">
          <div className="antishot-card-icon">⚠️</div>
          <h3 className="antishot-card-title--warning">
            CẢNH BÁO CHỐNG GIAN LẬN PHÒNG THI
          </h3>
          <p className="antishot-card-desc">
            Hệ thống đã che toàn bộ màn hình thi và ghi lại nhật ký vi phạm. Mọi hành vi chụp màn hình, chuyển tab hoặc rời khỏi cửa sổ thi đều bị tính lỗi.
          </p>

          {lastReason && <div className="antishot-reason-pill">{lastReason}</div>}

          <div className="antishot-counter-box">
            <div className="antishot-counter-line">
              Số lần vi phạm: {violations}
              {maxViolations > 0 ? ` / ${maxViolations} lần` : ' lần'}
            </div>
            {penaltyPercent > 0 && (
              <div className="antishot-penalty-line">
                Mức phạt dự kiến hiện tại: -{penaltyPercent}% điểm bài thi
              </div>
            )}
          </div>

          <button
            type="button"
            id="antishot-resume-btn"
            className="antishot-resume-btn"
            onClick={handleResumeExam}
          >
            Tiếp tục làm bài
          </button>
        </div>
      )}
    </div>,
    document.body
  );
}
