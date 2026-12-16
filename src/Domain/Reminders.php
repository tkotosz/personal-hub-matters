<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * When matters remind the owner, and what the reminders say.
 *
 * Defaults by kind: a deadline 14, 7, 3, 2 and 1 days before at 09:00, on the day at 09:00, 13:00
 * and 17:00, then every day at 09:00 while it is open and overdue; a matter at a time with a time
 * the day before at 18:00 and an hour before; a whole-day one (a birthday) 3 days before at 09:00
 * and on the day at 08:00; none without a time.
 *
 * A step is due when its moment has come, not more than a day ago (a worker that was down does not
 * send a pile of stale reminders), not before the matter was made, not in a snooze, and not sent
 * before for that occurrence.
 */
final readonly class Reminders
{
    private const string OVERDUE_AT = '09:00';

    /** @return list<ReminderStep> */
    public static function defaultsFor(Timing $timing): array
    {
        $steps = match (true) {
            $timing->kind === TimeKind::Deadline => [
                ['P14D', '09:00'], ['P7D', '09:00'], ['P3D', '09:00'], ['P2D', '09:00'], ['P1D', '09:00'],
                ['P0D', '09:00'], ['P0D', '13:00'], ['P0D', '17:00'],
            ],
            $timing->kind === TimeKind::At && $timing->time !== null => [['P1D', '18:00'], ['PT1H', null]],
            $timing->kind === TimeKind::At => [['P3D', '09:00'], ['P0D', '08:00']],
            default => [],
        };
        $made = [];
        foreach ($steps as [$before, $at]) {
            $step = ReminderStep::from($before, $at);
            if ($step instanceof ReminderStep) {
                $made[] = $step;
            }
        }

        return $made;
    }

    /**
     * The reminders of a matter due now.
     *
     * @param list<string> $sent the keys of those sent before (`DueReminder::key()`)
     * @return list<DueReminder>
     */
    public static function due(Matter $matter, DateTimeImmutable $now, DateTimeZone $zone, array $sent): array
    {
        $timing = $matter->timing;
        if (!$matter->isOpen() || $timing->day === null || $timing->isPast($now, $zone)) {
            return [];
        }
        $today = Day::ofMoment($now, $zone);
        $steps = $matter->reminderSteps();
        $ahead = 1;
        foreach ($steps as $step) {
            $ahead = max($ahead, $step->daysAhead() + 1);
        }
        $days = $timing->isRecurring() ? $timing->daysBetween(
            $today->plusDays(-1),
            $today->plusDays($ahead),
        ) : [$timing->day];
        $sent = array_flip($sent);
        $due = [];
        foreach ($days as $day) {
            $start = $timing->startsOn($day, $zone);
            foreach ($steps as $step) {
                $moment = $step->moment($day, $start, $zone);
                $reminder = new DueReminder(
                    $matter->id,
                    $day,
                    $step->key(),
                    self::notification($matter, $day, $step->key(), $today, $zone),
                );
                if (self::isDue($matter, $moment, $now, $zone) && !isset($sent[$reminder->key()])) {
                    $due[] = $reminder;
                }
            }
        }
        $overdueSince = $timing->day;
        if ($matter->reminders === null && $timing->kind === TimeKind::Deadline && $overdueSince->isBefore($today)) {
            $step = "overdue:$today->iso";
            $reminder = new DueReminder(
                $matter->id,
                $overdueSince,
                $step,
                self::notification($matter, $overdueSince, $step, $today, $zone),
            );
            $moment = $today->at(self::OVERDUE_AT, $zone);
            if (self::isDue($matter, $moment, $now, $zone) && !isset($sent[$reminder->key()])) {
                $due[] = $reminder;
            }
        }

        return $due;
    }

    /** When its next reminder goes out (after now), or null when none will (closed, no steps, all past). */
    public static function next(Matter $matter, DateTimeImmutable $now, DateTimeZone $zone): ?DateTimeImmutable
    {
        $timing = $matter->timing;
        if (!$matter->isOpen() || $timing->day === null || $timing->isPast($now, $zone)) {
            return null;
        }
        $today = Day::ofMoment($now, $zone);
        $next = null;
        $steps = $matter->reminderSteps();
        $ahead = 1;
        foreach ($steps as $step) {
            $ahead = max($ahead, $step->daysAhead() + 1);
        }
        $day = $timing->nextOnOrAfter($today->plusDays(-1)) ?? $timing->day;
        $days = $timing->isRecurring() ? $timing->daysBetween($day, $day->plusDays(400)) : [$timing->day];
        foreach (array_slice($days, 0, 3) as $day) {
            foreach ($steps as $step) {
                $moment = $step->moment($day, $timing->startsOn($day, $zone), $zone);
                $snoozed = $matter->snoozedUntil !== null && Day::ofMoment(
                    $moment,
                    $zone,
                )->isBefore($matter->snoozedUntil);
                if ($moment > $now && !$snoozed && ($next === null || $moment < $next)) {
                    $next = $moment;
                }
            }
        }
        if ($next === null && $matter->reminders === null && $timing->kind === TimeKind::Deadline) {
            $overdue = $today->at(self::OVERDUE_AT, $zone);
            $next = $overdue > $now ? $overdue : $today->plusDays(1)->at(self::OVERDUE_AT, $zone);
            $snooze = $matter->snoozedUntil;
            if ($snooze !== null && Day::ofMoment($next, $zone)->isBefore($snooze)) {
                $next = $snooze->at(self::OVERDUE_AT, $zone);
            }
        }

        return $next;
    }

    /** The notification when a matter that blocked another closes. */
    public static function unblocked(Matter $blocked, Matter $blocker): Notification
    {
        return new Notification(
            "unblocked:$blocked->id:$blocker->id",
            'No longer waiting: ' . $blocked->title->asString(),
            $blocker->title->asString() . ' is closed' . ($blocker->outcome === null ? '.' : ": $blocker->outcome"),
            "/matters/$blocked->id",
            Urgency::Normal,
        );
    }

    private static function isDue(
        Matter $matter,
        DateTimeImmutable $moment,
        DateTimeImmutable $now,
        DateTimeZone $zone,
    ): bool {
        return $moment <= $now
            && $moment > $now->modify('-1 day')
            && $moment >= $matter->createdAt
            && ($matter->snoozedUntil === null || !Day::ofMoment($moment, $zone)->isBefore($matter->snoozedUntil));
    }

    private static function notification(
        Matter $matter,
        Day $day,
        string $step,
        Day $today,
        DateTimeZone $zone,
    ): Notification {
        $timing = $matter->timing;
        $left = $today->daysUntil($day);
        $when = match (true) {
            $left === 0 => 'today',
            $left === 1 => 'tomorrow',
            default => 'on ' . $day->at(null, $zone)->format('D j M'),
        };
        if ($timing->kind === TimeKind::Deadline) {
            $text = match (true) {
                $left < 0 => 'Overdue since ' . $day->at(null, $zone)->format('D j M') . '.',
                $left === 0 => 'Due today' . ($timing->time === null ? '.' : " by $timing->time."),
                $left === 1 => 'Due tomorrow.',
                default => "Due in $left days, $when.",
            };
            $urgency = $left <= 0 ? Urgency::High : Urgency::Normal;
        } else {
            $years = $timing->yearsOn($day);
            $count = match (true) {
                $years === null => null,
                $timing->countStyle === CountStyle::Age => "turns $years",
                default => self::ordinal($years) . ' anniversary',
            };
            $text = ucfirst($when)
                . ($timing->time === null ? '' : " at $timing->time")
                . ($count === null ? '.' : ": $count.");
            // At a time: a held reminder may come too late, so the phone shows it at once.
            $urgency = $timing->time === null ? Urgency::Normal : Urgency::High;
        }

        return new Notification(
            "reminder:$matter->id:$day->iso:$step",
            $matter->title->asString(),
            $text,
            "/matters/$matter->id",
            $urgency,
        );
    }

    private static function ordinal(int $number): string
    {
        $suffix = match (true) {
            $number % 100 >= 11 && $number % 100 <= 13 => 'th',
            $number % 10 === 1 => 'st',
            $number % 10 === 2 => 'nd',
            $number % 10 === 3 => 'rd',
            default => 'th',
        };

        return "$number$suffix";
    }
}
