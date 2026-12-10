<?php

namespace App\Enums;

enum ExamSessionStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Ongoing = 'ongoing';
    case Ended = 'ended';
    case Cancelled = 'cancelled';
}
