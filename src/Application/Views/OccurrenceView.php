<?php

declare(strict_types=1);

namespace App\Application\Views;

use App\Domain\Day;
use App\Domain\Item;
use App\Domain\Matter;

/**
 * A matter on one day: an agenda entry, or one occurrence of a recurring matter with the items
 * that belong to it; `years` counts since the first year ("turns 35").
 */
final readonly class OccurrenceView
{
    /** @param list<Item> $items */
    public function __construct(
        public Matter $matter,
        public Day $day,
        public ?int $years,
        public array $items,
        public int $matterItemCount,
    ) {
    }
}
