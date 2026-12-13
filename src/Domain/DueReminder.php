<?php

declare(strict_types=1);

namespace App\Domain;

/** A reminder whose moment has come: which matter, which occurrence (day), which step, and what it says. */
final readonly class DueReminder
{
    public function __construct(
        public string $matterId,
        public Day $day,
        public string $step,
        public Notification $notification,
    ) {
    }

    /** What names it among the reminders sent: `<day>|<step>`. */
    public function key(): string
    {
        return "{$this->day->iso}|$this->step";
    }
}
