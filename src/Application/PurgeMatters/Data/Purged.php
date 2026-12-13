<?php

declare(strict_types=1);

namespace App\Application\PurgeMatters\Data;

/** The result: how many matters were removed for good. */
final readonly class Purged
{
    public function __construct(public int $count)
    {
    }
}
