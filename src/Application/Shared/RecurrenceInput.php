<?php

declare(strict_types=1);

namespace App\Application\Shared;

/**
 * A recurrence as given: `DAILY|WEEKLY|MONTHLY|YEARLY`, every `interval`, weekdays `MO`…`SU`, until a
 * day or a count.
 */
final readonly class RecurrenceInput
{
    /** @param list<string> $weekdays */
    public function __construct(
        public string $frequency,
        public int $interval = 1,
        public array $weekdays = [],
        public ?string $until = null,
        public ?int $count = null,
    ) {
    }
}
