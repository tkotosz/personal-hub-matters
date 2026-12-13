<?php

declare(strict_types=1);

namespace App\Domain;

/** Open until the owner closes it; closed with an outcome line. (A one-off event that is over is open but past.) */
enum MatterStatus: string
{
    case Open = 'OPEN';
    case Closed = 'CLOSED';
}
