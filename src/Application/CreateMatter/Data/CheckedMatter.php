<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Data;

use App\Domain\Timing;
use App\Domain\Title;

/** A new matter's title and time, checked. */
final readonly class CheckedMatter
{
    public function __construct(public Title $title, public Timing $timing)
    {
    }
}
