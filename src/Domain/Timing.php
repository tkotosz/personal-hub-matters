<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

use function Safe\preg_match;

/**
 * A matter's time. At a time: a day, maybe a local time (`HH:MM`) and a duration in minutes,
 * maybe a recurrence, and for a yearly one maybe a first year with what it counts ("turns 35").
 * By a deadline: the last day, maybe a time. None: nothing else.
 */
final readonly class Timing
{
    public const int MAX_DURATION = 60 * 24 * 31;

    private function __construct(
        public TimeKind $kind,
        public ?Day $day = null,
        public ?string $time = null,
        public ?int $durationMinutes = null,
        public ?Recurrence $recurrence = null,
        public ?int $firstYear = null,
        public ?CountStyle $countStyle = null,
    ) {
    }

    public static function none(): self
    {
        return new self(TimeKind::None);
    }

    /** The time, or why the parts given do not make one for their kind. */
    public static function from(
        TimeKind $kind,
        ?Day $day = null,
        ?string $time = null,
        ?int $durationMinutes = null,
        ?Recurrence $recurrence = null,
        ?int $firstYear = null,
        ?CountStyle $countStyle = null,
    ): self|InvalidInput {
        $path = ['input', 'time'];
        if ($kind === TimeKind::None) {
            return $day === null && $time === null && $durationMinutes === null && $recurrence === null
                && $firstYear === null
                ? new self(TimeKind::None)
                : new InvalidInput('INVALID_TIME', $path, 'A matter without a time has no day, time or recurrence.');
        }
        if ($day === null) {
            return new InvalidInput('INVALID_TIME', [...$path, 'date'], 'A day is needed (YYYY-MM-DD).');
        }
        if ($time !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            return new InvalidInput('INVALID_TIME', [...$path, 'time'], 'A time is HH:MM, 00:00 to 23:59.');
        }
        $more = $durationMinutes !== null || $recurrence !== null || $firstYear !== null;
        if ($kind === TimeKind::Deadline && $more) {
            return new InvalidInput('INVALID_TIME', $path, 'A deadline has a day (and maybe a time), nothing else.');
        }
        if ($durationMinutes !== null && ($durationMinutes < 1 || $durationMinutes > self::MAX_DURATION)) {
            return new InvalidInput(
                'INVALID_TIME',
                [...$path, 'durationMinutes'],
                'A duration is 1 minute to 31 days.',
            );
        }
        if ($firstYear !== null && $recurrence?->frequency !== Frequency::Yearly) {
            return new InvalidInput('INVALID_TIME', [...$path, 'firstYear'], 'Only a yearly matter counts years.');
        }
        if ($firstYear !== null && ($firstYear < 1 || $firstYear > $day->year())) {
            return new InvalidInput('INVALID_TIME', [...$path, 'firstYear'], 'The first year is not after the day.');
        }

        return new self(
            $kind,
            $day,
            $time,
            $durationMinutes,
            $recurrence,
            $firstYear,
            $firstYear === null ? null : ($countStyle ?? CountStyle::Anniversary),
        );
    }

    public function isRecurring(): bool
    {
        return $this->recurrence !== null;
    }

    /**
     * The days it falls on from `$from` to `$to`: a recurring matter's occurrences, else its day if
     * it is in between.
     *
     * @return list<Day>
     */
    public function daysBetween(Day $from, Day $to): array
    {
        if ($this->day === null) {
            return [];
        }
        if ($this->recurrence !== null) {
            return $this->recurrence->between($this->day, $from, $to);
        }

        return $this->day->isBefore($from) || $this->day->isAfter($to) ? [] : [$this->day];
    }

    /** The occurrence on or after a day (a recurring matter's), else the matter's own day. */
    public function nextOnOrAfter(Day $day): ?Day
    {
        if ($this->day === null || $this->recurrence === null) {
            return $this->day;
        }

        return $this->recurrence->nextOnOrAfter($this->day, $day);
    }

    /**
     * Up to `$count` occurrences before a day, the latest first (a recurring matter's only).
     *
     * @return list<Day>
     */
    public function before(Day $day, int $count): array
    {
        return $this->day === null || $this->recurrence === null ? [] : $this->recurrence->before(
            $this->day,
            $day,
            $count,
        );
    }

    /** How many years an occurrence counts since the first year ("turns 35"): null without a first year. */
    public function yearsOn(Day $occurrence): ?int
    {
        return $this->firstYear === null ? null : $occurrence->year() - $this->firstYear;
    }

    /** When an occurrence on a day starts: at its time, or at the start of the day. */
    public function startsOn(Day $day, DateTimeZone $zone): DateTimeImmutable
    {
        return $day->at($this->time, $zone);
    }

    /** When an occurrence on a day is over: start plus duration, or the end of its day. */
    public function endsOn(Day $day, DateTimeZone $zone): DateTimeImmutable
    {
        if ($this->time !== null) {
            return $day->at($this->time, $zone)->modify(sprintf('+%d minutes', $this->durationMinutes ?? 0));
        }

        return $day->plusDays(1)->at(null, $zone);
    }

    /** Whether it is a one-off event (at a time, not recurring) whose time is over. */
    public function isPast(DateTimeImmutable $now, DateTimeZone $zone): bool
    {
        return $this->kind === TimeKind::At && $this->recurrence === null && $this->day !== null
            && $this->endsOn($this->day, $zone) <= $now;
    }
}
