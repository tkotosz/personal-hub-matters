<?php

declare(strict_types=1);

namespace App\Application\Shared;

/**
 * A matter's time as given: its kind (`AT`, `DEADLINE`, `NONE`), a day (`YYYY-MM-DD`), a time
 * (`HH:MM`), a duration in minutes, a recurrence, and for a yearly one a first year and what it
 * counts (`AGE`, `ANNIVERSARY`).
 */
final readonly class TimeInput
{
    public function __construct(
        public string $kind,
        public ?string $date = null,
        public ?string $time = null,
        public ?int $durationMinutes = null,
        public ?RecurrenceInput $recurrence = null,
        public ?int $firstYear = null,
        public ?string $countStyle = null,
    ) {
    }

    public static function none(): self
    {
        return new self('NONE');
    }
}
