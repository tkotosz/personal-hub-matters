<?php

declare(strict_types=1);

namespace App\Domain;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Safe\DateTimeImmutable as SafeDateTimeImmutable;

use function Safe\preg_match;

/**
 * A calendar day in the owner's time zone, without a time: `2026-12-14`. Days compare by their
 * text (ISO 8601 sorts as time does).
 */
final readonly class Day
{
    /** @param non-empty-string $iso `YYYY-MM-DD` */
    private function __construct(public string $iso)
    {
    }

    /** The day a `YYYY-MM-DD` text names, or null when it names none (`2026-02-30`, `14.12.2026`). */
    public static function from(string $text): ?self
    {
        if ($text === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            return null;
        }
        [$year, $month, $day] = array_map(intval(...), explode('-', $text));

        return $year >= 1 && checkdate($month, $day, $year) ? new self($text) : null;
    }

    /**
     * The day a year, month and day give; a day past the month's end is the month's last day (31 Feb →
     * 28 or 29 Feb).
     */
    public static function of(int $year, int $month, int $day): self
    {
        $months = $year * 12 + $month - 1;
        $year = (int) floor($months / 12);
        $month = $months - $year * 12 + 1;
        $first = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-01', $year, $month));
        $last = $first === false ? 28 : (int) $first->format('t');

        return new self(sprintf('%04d-%02d-%02d', $year, $month, max(1, min($day, $last))));
    }

    /** The day a moment falls on in a time zone. */
    public static function ofMoment(DateTimeImmutable $moment, DateTimeZone $zone): self
    {
        return new self($moment->setTimezone($zone)->format('Y-m-d'));
    }

    public function year(): int
    {
        return (int) substr($this->iso, 0, 4);
    }

    public function month(): int
    {
        return (int) substr($this->iso, 5, 2);
    }

    public function dayOfMonth(): int
    {
        return (int) substr($this->iso, 8, 2);
    }

    /** 1 (Monday) to 7 (Sunday), as ISO 8601 counts. */
    public function weekday(): int
    {
        return (int) $this->midnight()->format('N');
    }

    public function plusDays(int $days): self
    {
        $interval = new DateInterval('P' . abs($days) . 'D');
        $moved = $days < 0 ? $this->midnight()->sub($interval) : $this->midnight()->add($interval);

        return new self($moved->format('Y-m-d'));
    }

    /** Whole days from this day to the other (negative when the other is earlier). */
    public function daysUntil(self $other): int
    {
        return intdiv($other->midnight()->getTimestamp() - $this->midnight()->getTimestamp(), 86400);
    }

    public function isBefore(self $other): bool
    {
        return $this->iso < $other->iso;
    }

    public function isAfter(self $other): bool
    {
        return $this->iso > $other->iso;
    }

    public function equals(self $other): bool
    {
        return $this->iso === $other->iso;
    }

    /** The moment the day starts at a local time (`HH:MM`, 00:00 when null) in a time zone. */
    public function at(?string $time, DateTimeZone $zone): DateTimeImmutable
    {
        $moment = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $this->iso . ' ' . ($time ?? '00:00'), $zone);

        return $moment === false ? $this->midnight() : $moment;
    }

    private function midnight(): DateTimeImmutable
    {
        $midnight = DateTimeImmutable::createFromFormat('!Y-m-d', $this->iso, new DateTimeZone('UTC'));

        return $midnight === false ? new SafeDateTimeImmutable('@0') : $midnight;
    }
}
