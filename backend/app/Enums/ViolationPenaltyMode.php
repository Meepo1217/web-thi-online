<?php

namespace App\Enums;

enum ViolationPenaltyMode: string
{
    case None = 'none';
    case Proportional = 'proportional';
    case ZeroOnLimit = 'zero_on_limit';
    case ZeroAny = 'zero_any';
}
