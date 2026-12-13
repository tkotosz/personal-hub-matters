<?php

declare(strict_types=1);

namespace App\Domain;

/** What a yearly matter with a first year counts: an age ("turns 35") or an anniversary ("10th anniversary"). */
enum CountStyle: string
{
    case Age = 'AGE';
    case Anniversary = 'ANNIVERSARY';
}
