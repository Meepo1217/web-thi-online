<?php

namespace App\Enums;

enum ExamResultStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case AutoSubmitted = 'auto_submitted';
    case Graded = 'graded';
    case Disqualified = 'disqualified';
}
