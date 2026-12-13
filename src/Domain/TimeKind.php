<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A matter's kind of time: at a time (a day, maybe a time and a duration, maybe recurring), by a
 * deadline (done whenever before a day), or none (collecting; never overdue).
 */
enum TimeKind: string
{
    case At = 'AT';
    case Deadline = 'DEADLINE';
    case None = 'NONE';
}
