<?php

declare(strict_types=1);

namespace App\Application\CloseMatter\Data;

/** The command: a matter to close, with an outcome line (blank: none). */
final readonly class Closing
{
    public function __construct(public string $id, public ?string $outcome = null)
    {
    }
}
