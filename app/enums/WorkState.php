<?php

namespace App\Enums;

enum WorkState: string
{
    case NOT_STARTED = 'NOT_STARTED';
    case WORKING = 'WORKING';
    case ON_BREAK = 'ON_BREAK';
    case CLOCKED_OUT = 'CLOCKED_OUT';
}
