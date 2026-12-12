<?php

namespace App\Enums;

enum LateSubmitPolicy: string
{
    case AutoSubmit = 'auto_submit';
    case ZeroScore = 'zero_score';
}
