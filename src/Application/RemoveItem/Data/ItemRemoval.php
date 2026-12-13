<?php

declare(strict_types=1);

namespace App\Application\RemoveItem\Data;

/** The command: an item to take out of its matter's timeline. */
final readonly class ItemRemoval
{
    public function __construct(public string $itemId)
    {
    }
}
