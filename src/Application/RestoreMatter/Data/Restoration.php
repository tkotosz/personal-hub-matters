<?php

declare(strict_types=1);

namespace App\Application\RestoreMatter\Data;

/** The command: the matter to restore. */
final readonly class Restoration
{
    public function __construct(public string $id)
    {
    }
}
