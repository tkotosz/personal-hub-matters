<?php

declare(strict_types=1);

namespace App\Application\Views;

use App\Domain\Matter;

/**
 * A link as one matter sees it: `kind` from its side (`BLOCKS`, `BLOCKED_BY`, `BEFORE`, `AFTER`,
 * `PART_OF`, `CONTAINS`, `RELATED`) and the other matter.
 */
final readonly class LinkView
{
    public function __construct(public string $kind, public Matter $other)
    {
    }
}
