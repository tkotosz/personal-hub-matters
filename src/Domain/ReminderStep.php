<?php

declare(strict_types=1);

namespace App\Domain;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

use function Safe\preg_match;

/**
 * When a reminder goes out, relative to an occurrence's day: `before` an ISO 8601 duration. With
 * `at` (a local time, `HH:MM`) it goes out on the day `before`'s days ahead, at that time
 * (`P3D` at `09:00`: three days before, at nine); without, exactly `before` ahead of the start
 * (`PT1H`: an hour before).
 */
final readonly class ReminderStep
{
    private function __construct(public string $before, public ?string $at, private DateInterval $interval)
    {
    }

    /** The step, or why the parts make none. */
    public static function from(string $before, ?string $at, int $index = 0): self|InvalidInput
    {
        $path = ['input', 'reminders', (string) $index];
        if (preg_match('/^P(?!$)(\d+D)?(T(?=\d)(\d+H)?(\d+M)?)?$/', $before) !== 1) {
            return new InvalidInput(
                'INVALID_REMINDERS',
                $path,
                'before is a duration in days, hours and minutes: P3D, PT1H, P1DT2H.',
            );
        }
        if ($at !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $at) !== 1) {
            return new InvalidInput('INVALID_REMINDERS', $path, 'at is a time, HH:MM.');
        }
        try {
            $interval = new DateInterval($before);
        } catch (Exception) {
            return new InvalidInput('INVALID_REMINDERS', $path, 'before is not a duration.');
        }
        if ($at !== null && ($interval->h !== 0 || $interval->i !== 0)) {
            return new InvalidInput('INVALID_REMINDERS', $path, 'With at, before is whole days (P3D).');
        }

        return new self($before, $at, $interval);
    }

    /** What names the step among a matter's: `P3D@09:00`, `PT1H`. */
    public function key(): string
    {
        return $this->at === null ? $this->before : "$this->before@$this->at";
    }

    /** Whole days ahead of the occurrence's day it may go out (for a fixed time, its days; else rounded up). */
    public function daysAhead(): int
    {
        return $this->interval->d + ($this->interval->h > 0 || $this->interval->i > 0 ? 1 : 0);
    }

    /** When it goes out for an occurrence starting at `$start` on `$day`. */
    public function moment(Day $day, DateTimeImmutable $start, DateTimeZone $zone): DateTimeImmutable
    {
        return $this->at === null ? $start->sub($this->interval) : $day->plusDays(-$this->interval->d)->at(
            $this->at,
            $zone,
        );
    }
}
