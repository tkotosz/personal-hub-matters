<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\Shared\RecurrenceInput;
use App\Application\Shared\ReminderInput;
use App\Application\Shared\TimeInput;

/**
 * GraphQL's arguments read into the use cases' inputs. GraphQL has checked their types already;
 * these only read them (a missing optional one is null).
 */
final readonly class Arguments
{
    /** @param array<string, mixed> $args */
    public static function string(array $args, string $name): ?string
    {
        return is_string($args[$name] ?? null) ? $args[$name] : null;
    }

    /** @param array<string, mixed> $args */
    public static function int(array $args, string $name): ?int
    {
        return is_int($args[$name] ?? null) ? $args[$name] : null;
    }

    /**
     * A list of strings, or null when it is not given.
     *
     * @param array<string, mixed> $args
     * @return list<string>|null
     */
    public static function strings(array $args, string $name): ?array
    {
        $list = $args[$name] ?? null;

        return is_array($list) ? array_values(array_filter($list, is_string(...))) : null;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public static function input(array $args, string $name = 'input'): array
    {
        $input = $args[$name] ?? null;
        if (!is_array($input)) {
            return [];
        }
        $named = [];
        foreach ($input as $key => $value) {
            $named[(string) $key] = $value;
        }

        return $named;
    }

    /** @param array<string, mixed> $time */
    public static function time(array $time): TimeInput
    {
        $recurrence = self::input($time, 'recurrence');

        return new TimeInput(
            self::string($time, 'kind') ?? '',
            self::string($time, 'date'),
            self::string($time, 'time'),
            self::int($time, 'durationMinutes'),
            $recurrence === [] ? null : new RecurrenceInput(
                self::string($recurrence, 'frequency') ?? '',
                self::int($recurrence, 'interval') ?? 1,
                array_values(array_filter(
                    is_array($recurrence['weekdays'] ?? null) ? $recurrence['weekdays'] : [],
                    is_string(...),
                )),
                self::string($recurrence, 'until'),
                self::int($recurrence, 'count'),
            ),
            self::int($time, 'firstYear'),
            self::string($time, 'countStyle'),
        );
    }

    /**
     * @param array<string, mixed> $input
     * @return list<ReminderInput>|null
     */
    public static function reminders(array $input): ?array
    {
        if (!is_array($input['reminders'] ?? null)) {
            return null;
        }
        $steps = [];
        foreach ($input['reminders'] as $step) {
            if (is_array($step) && is_string($step['before'] ?? null)) {
                $steps[] = new ReminderInput($step['before'], is_string($step['at'] ?? null) ? $step['at'] : null);
            }
        }

        return $steps;
    }

    /**
     * `first` (1 to 100, `$default` when not given) and the offset `after` names (0 at the start, and
     * for a cursor that is not ours). A cursor is the offset, base64 (`cursor()`); the SDK's
     * cursors hold ids, so its decoder refuses these.
     *
     * @param array<string, mixed> $args
     * @return array{int<1, 100>, int<0, max>}
     */
    public static function paging(array $args, int $default = 20): array
    {
        $first = max(1, min(100, self::int($args, 'first') ?? $default));
        $cursor = self::string($args, 'after') ?? '';
        // false is an answer here, not a failure: a cursor that is not ours
        $after = base64_decode($cursor, true); // @phpstan-ignore theCodingMachineSafe.function
        $offset = is_string($after) && ctype_digit($after) ? (int) $after : 0;

        return [$first, max(0, $offset)];
    }

    /** The cursor of the page that starts at an offset (paging() reads it). */
    public static function cursor(int $offset): string
    {
        return base64_encode((string) $offset);
    }
}
