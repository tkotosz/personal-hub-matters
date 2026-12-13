<?php

declare(strict_types=1);

namespace App\Application\Views;

use App\Domain\Day;
use App\Domain\Item;
use App\Domain\Matter;
use DateTimeImmutable;

/**
 * A matter with everything its page shows: its items (newest first), its links from its side,
 * the open matters it waits for, when its next reminder goes out, whether it is past (a one-off
 * event that is over), and for a recurring one its occurrences around today (the latest past ones,
 * then the next ones).
 */
final readonly class MatterView
{
    /**
     * @param list<Item> $items
     * @param list<LinkView> $links
     * @param list<Matter> $waitsFor
     * @param list<OccurrenceView> $occurrences
     */
    public function __construct(
        public Matter $matter,
        public array $items,
        public array $links,
        public array $waitsFor,
        public ?DateTimeImmutable $nextReminderAt,
        public bool $isPast,
        public ?Day $nextOccurrence,
        public array $occurrences,
    ) {
    }
}
