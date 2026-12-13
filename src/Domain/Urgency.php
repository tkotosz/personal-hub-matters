<?php

declare(strict_types=1);

namespace App\Domain;

/** A notification's urgency, as personal-hub's contract/notifications.md names them. */
enum Urgency: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
