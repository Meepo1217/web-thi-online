<?php

namespace App\Enums;

enum ViolationType: string
{
    case TabSwitch = 'tab_switch';
    case ExitFullscreen = 'exit_fullscreen';
    case WindowBlur = 'window_blur';
    case CopyPaste = 'copy_paste';
    case ScreenshotAttempt = 'screenshot_attempt';
    case DevtoolsOpen = 'devtools_open';
    case IpChanged = 'ip_changed';
    case TeacherWarning = 'teacher_warning';
}
