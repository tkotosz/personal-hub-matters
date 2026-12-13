<?php

declare(strict_types=1);

namespace App\Application\RemoveItem\Data;

use App\Domain\Matter;

/** The result: which item went, and its matter. */
final readonly class RemovedItem
{
    public function __construct(public string $itemId, public Matter $matter)
    {
    }
}
