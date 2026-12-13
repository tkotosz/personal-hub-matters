<?php

declare(strict_types=1);

namespace App\Application\CloseMatter\Data;

use App\Domain\Matter;

/** A matter just closed (the next step tells the matters it blocked). */
final readonly class ClosedMatter
{
    public function __construct(public Matter $matter)
    {
    }
}
