<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\CountStyle;
use App\Domain\Day;
use App\Domain\Frequency;
use App\Domain\InvalidInput;
use App\Domain\Recurrence;
use App\Domain\ReminderStep;
use App\Domain\TimeKind;
use App\Domain\Timing;
use App\Domain\Weekday;

/** What was given, read into the domain's values: a time, reminder steps, an occurrence's day. */
final readonly class ReadInput
{
    public static function timing(TimeInput $input): Timing|InvalidInput
    {
        $path = ['input', 'time'];
        $kind = TimeKind::tryFrom($input->kind);
        if ($kind === null) {
            return new InvalidInput('INVALID_TIME', [...$path, 'kind'], 'The kind is AT, DEADLINE or NONE.');
        }
        $day = null;
        if ($input->date !== null) {
            $day = Day::from($input->date);
            if ($day === null) {
                return new InvalidInput('INVALID_TIME', [...$path, 'date'], 'A day is YYYY-MM-DD.');
            }
        }
        $recurrence = null;
        if ($input->recurrence !== null) {
            $recurrence = self::recurrence($input->recurrence);
            if ($recurrence instanceof InvalidInput) {
                return $recurrence;
            }
        }
        $countStyle = null;
        if ($input->countStyle !== null) {
            $countStyle = CountStyle::tryFrom($input->countStyle);
            if ($countStyle === null) {
                return new InvalidInput('INVALID_TIME', [...$path, 'countStyle'], 'It counts AGE or ANNIVERSARY.');
            }
        }

        return Timing::from(
            $kind,
            $day,
            $input->time,
            $input->durationMinutes,
            $recurrence,
            $input->firstYear,
            $countStyle,
        );
    }

    /**
     * @param list<ReminderInput> $inputs
     * @return list<ReminderStep>|InvalidInput
     */
    public static function reminders(array $inputs): array|InvalidInput
    {
        $steps = [];
        foreach ($inputs as $index => $input) {
            $step = ReminderStep::from($input->before, $input->at, $index);
            if ($step instanceof InvalidInput) {
                return $step;
            }
            $steps[$step->key()] = $step;
        }
        if (count($steps) > 20) {
            return new InvalidInput('INVALID_REMINDERS', ['input', 'reminders'], 'At most 20 reminder steps.');
        }

        return array_values($steps);
    }

    /** An occurrence's day as given, or null when none was given. */
    public static function day(?string $text, string $field): Day|InvalidInput|null
    {
        if ($text === null) {
            return null;
        }

        return Day::from($text) ?? new InvalidInput('INVALID_DATE', ['input', $field], 'A day is YYYY-MM-DD.');
    }

    private static function recurrence(RecurrenceInput $input): Recurrence|InvalidInput
    {
        $path = ['input', 'time', 'recurrence'];
        $frequency = Frequency::tryFrom($input->frequency);
        if ($frequency === null) {
            return new InvalidInput('INVALID_TIME', [...$path, 'frequency'], 'DAILY, WEEKLY, MONTHLY or YEARLY.');
        }
        $weekdays = [];
        foreach ($input->weekdays as $name) {
            $weekday = Weekday::tryFrom($name);
            if ($weekday === null) {
                return new InvalidInput(
                    'INVALID_TIME',
                    [...$path, 'weekdays'],
                    'Weekdays are MO, TU, WE, TH, FR, SA, SU.',
                );
            }
            $weekdays[] = $weekday;
        }
        $until = null;
        if ($input->until !== null) {
            $until = Day::from($input->until);
            if ($until === null) {
                return new InvalidInput('INVALID_TIME', [...$path, 'until'], 'until is a day, YYYY-MM-DD.');
            }
        }

        return Recurrence::from($frequency, $input->interval, $weekdays, $until, $input->count);
    }
}
