<?php

declare(strict_types=1);

namespace App\Application\ReopenMatter\Data;

/** The command: the matter to reopen. */
final readonly class Reopening
{
    public function __construct(public string $id)
    {
    }
}
