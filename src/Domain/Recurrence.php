<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * How a matter at a time comes back: a subset of RFC 5545's RRULE, kept as fields. Every
 * `interval` days, weeks (on the weekdays listed, or the start's), months or years, from the start
 * day, until a day or for a count of times, or forever.
 *
 * Monthly and yearly keep the start's day of the month; a month without it uses its last day (a
 * 31st falls on the 30th, 29 February on 28 February). RFC 5545 skips such months instead.
 */
final readonly class Recurrence
{
    public const int MAX_INTERVAL = 1000;
    public const int MAX_COUNT = 10000;

    /** @param list<Weekday> $weekdays sorted, no repeats; only for weekly */
    private function __construct(
        public Frequency $frequency,
        public int $interval,
        public array $weekdays,
        public ?Day $until,
        public ?int $count,
    ) {
    }

    /**
     * The recurrence, or why it is none.
     *
     * @param list<Weekday> $weekdays
     */
    public static function from(
        Frequency $frequency,
        int $interval = 1,
        array $weekdays = [],
        ?Day $until = null,
        ?int $count = null,
    ): self|InvalidInput {
        $path = ['input', 'time', 'recurrence'];
        if ($interval < 1 || $interval > self::MAX_INTERVAL) {
            return new InvalidInput(
                'INVALID_TIME',
                [...$path, 'interval'],
                'Every 1 to 1000 days, weeks, months or years.',
            );
        }
        if ($weekdays !== [] && $frequency !== Frequency::Weekly) {
            return new InvalidInput(
                'INVALID_TIME',
                [...$path, 'weekdays'],
                'Weekdays are only for a weekly recurrence.',
            );
        }
        if ($until !== null && $count !== null) {
            return new InvalidInput('INVALID_TIME', $path, 'Either until a day or a count of times, not both.');
        }
        if ($count !== null && ($count < 1 || $count > self::MAX_COUNT)) {
            return new InvalidInput('INVALID_TIME', [...$path, 'count'], 'A count is 1 to 10000 times.');
        }
        $unique = [];
        foreach ($weekdays as $weekday) {
            $unique[$weekday->number()] = $weekday;
        }
        ksort($unique);

        return new self($frequency, $interval, array_values($unique), $until, $count);
    }

    /**
     * The days it falls on from `$from` to `$to` (both included), for a matter starting on `$start`.
     *
     * @return list<Day> in order
     */
    public function between(Day $start, Day $from, Day $to): array
    {
        $days = [];
        $index = 0;
        $period = $this->count === null ? $this->firstPeriodReaching($start, $from) : 0;
        // a period is one step of the rule (a day, a week, a month, a year times the interval)
        for (; $period < 1_000_000; ++$period) {
            $periodDays = $this->daysOfPeriod($start, $period);
            if ($periodDays === []) {
                continue;
            }
            foreach ($periodDays as $day) {
                if ($day->isBefore($start)) {
                    continue;
                }
                ++$index;
                if (
                    ($this->count !== null && $index > $this->count)
                    || ($this->until !== null && $day->isAfter($this->until))
                    || $day->isAfter($to)
                ) {
                    return $days;
                }
                if (!$day->isBefore($from)) {
                    $days[] = $day;
                }
            }
        }

        return $days;
    }

    /** The first day it falls on, on or after `$day`, or null when it has ended by then. */
    public function nextOnOrAfter(Day $start, Day $day): ?Day
    {
        $from = $day->isBefore($start) ? $start : $day;
        $span = match ($this->frequency) {
            Frequency::Daily => $this->interval,
            Frequency::Weekly => 7 * $this->interval,
            Frequency::Monthly => 31 * $this->interval,
            Frequency::Yearly => 366 * $this->interval,
        };

        return $this->between($start, $from, $from->plusDays($span))[0] ?? null;
    }

    /**
     * Up to `$count` days it fell on before `$day`, the latest first.
     *
     * @return list<Day>
     */
    public function before(Day $start, Day $day, int $count): array
    {
        if (!$start->isBefore($day) || $count < 1) {
            return [];
        }
        $span = match ($this->frequency) {
            Frequency::Daily => $this->interval,
            Frequency::Weekly => 7 * $this->interval,
            Frequency::Monthly => 31 * $this->interval,
            Frequency::Yearly => 366 * $this->interval,
        };
        $from = $day->plusDays(-$span * ($count + 1));
        $days = $this->between($start, $from->isBefore($start) ? $start : $from, $day->plusDays(-1));

        return array_slice(array_reverse($days), 0, $count);
    }

    /** In words: "every day", "every 2 weeks on tue and thu", "every 6 months", "every year". */
    public function text(): string
    {
        $unit = match ($this->frequency) {
            Frequency::Daily => 'day',
            Frequency::Weekly => 'week',
            Frequency::Monthly => 'month',
            Frequency::Yearly => 'year',
        };
        $text = $this->interval === 1 ? "every $unit" : "every $this->interval {$unit}s";
        if ($this->weekdays !== []) {
            $names = array_map(static fn (Weekday $w): string => $w->short(), $this->weekdays);
            $last = array_pop($names);
            $text .= ' on ' . ($names === [] ? $last : implode(', ', $names) . " and $last");
        }
        if ($this->until !== null) {
            $text .= " until {$this->until->iso}";
        } elseif ($this->count !== null) {
            $text .= ", $this->count times";
        }

        return $text;
    }

    /** @return list<Day> the days of one period, in order (a weekly period's weekdays) */
    private function daysOfPeriod(Day $start, int $period): array
    {
        $step = $period * $this->interval;

        return match ($this->frequency) {
            Frequency::Daily => [$start->plusDays($step)],
            Frequency::Weekly => $this->weekDays($start, $step),
            Frequency::Monthly => [Day::of($start->year(), $start->month() + $step, $start->dayOfMonth())],
            Frequency::Yearly => [Day::of($start->year() + $step, $start->month(), $start->dayOfMonth())],
        };
    }

    /** @return list<Day> */
    private function weekDays(Day $start, int $weeks): array
    {
        $monday = $start->plusDays(1 - $start->weekday() + 7 * $weeks);
        if ($this->weekdays === []) {
            return [$monday->plusDays($start->weekday() - 1)];
        }

        return array_map(static fn (Weekday $w): Day => $monday->plusDays($w->number() - 1), $this->weekdays);
    }

    /** Without a count, the periods before `$from` can be skipped: the first one that may reach it. */
    private function firstPeriodReaching(Day $start, Day $from): int
    {
        $days = $start->daysUntil($from);
        if ($days <= 0) {
            return 0;
        }
        $periods = match ($this->frequency) {
            Frequency::Daily => intdiv($days, $this->interval),
            Frequency::Weekly => intdiv($days, 7 * $this->interval),
            Frequency::Monthly => intdiv($days, 31 * $this->interval),
            Frequency::Yearly => intdiv($days, 366 * $this->interval),
        };

        return max(0, $periods - 1);
    }
}
