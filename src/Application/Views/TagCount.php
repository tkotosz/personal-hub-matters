<?php

declare(strict_types=1);

namespace App\Application\Views;

/** A tag in use and on how many matters (not deleted) it is. */
final readonly class TagCount
{
    public function __construct(public string $name, public int $count)
    {
    }
}
