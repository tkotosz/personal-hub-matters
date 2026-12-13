<?php

declare(strict_types=1);

namespace App\Application\ShowMatter\Data;

/** The query: one matter, by id (a deleted one too, so it can be restored). */
final readonly class MatterQuery
{
    public function __construct(public string $id)
    {
    }
}
