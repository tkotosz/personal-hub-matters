<?php

declare(strict_types=1);

namespace App\Application\AddItem\Data;

use App\Domain\Item;
use App\Domain\Matter;

/** The result: the item kept, and its matter (touched). */
final readonly class AddedItem
{
    public function __construct(public Item $item, public Matter $matter)
    {
    }
}
