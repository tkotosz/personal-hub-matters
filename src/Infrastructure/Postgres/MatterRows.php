<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\CountStyle;
use App\Domain\Day;
use App\Domain\FileRef;
use App\Domain\Frequency;
use App\Domain\Item;
use App\Domain\ItemKind;
use App\Domain\Matter;
use App\Domain\MatterStatus;
use App\Domain\Recurrence;
use App\Domain\ReminderStep;
use App\Domain\Tag;
use App\Domain\TimeKind;
use App\Domain\Timing;
use App\Domain\Title;
use App\Domain\Weekday;
use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use RuntimeException;

/**
 * Matters and items to the tables' rows and back: times written as UTC with microseconds, read
 * back through to_char() (the columns `MATTER_COLUMNS` and `ITEM_COLUMNS` name), the recurrence,
 * the reminder steps and the tags as JSON.
 */
final readonly class MatterRows
{
    /** how a time is written: UTC, microseconds */
    public const string TIME = 'Y-m-d H:i:s.uP';

    private const string TEXT = "'YYYY-MM-DD\"T\"HH24:MI:SS.US\"Z\"'";
    private const string READ = 'Y-m-d\TH:i:s.u\Z';

    public const string MATTER_COLUMNS = 'id, title, time_kind, to_char(day, \'YYYY-MM-DD\') AS day, time, '
        . 'duration_minutes, recurrence, first_year, count_style, reminders, '
        . 'to_char(snoozed_until, \'YYYY-MM-DD\') AS snoozed_until, status, outcome, tags, '
        . "to_char(created_at AT TIME ZONE 'UTC', " . self::TEXT . ') AS created_at, '
        . "to_char(touched_at AT TIME ZONE 'UTC', " . self::TEXT . ') AS touched_at, '
        . "to_char(closed_at AT TIME ZONE 'UTC', " . self::TEXT . ') AS closed_at, '
        . "to_char(deleted_at AT TIME ZONE 'UTC', " . self::TEXT . ') AS deleted_at';

    public const string ITEM_COLUMNS = 'id, matter_id, kind, to_char(occurrence, \'YYYY-MM-DD\') AS occurrence, '
        . "to_char(created_at AT TIME ZONE 'UTC', " . self::TEXT . ') AS created_at, '
        . 'text, url, title, file_id, file_path, file_name, media_type, size';

    /** @return array<string, string|int|null> the matter's columns' values, by name */
    public static function matterRow(Matter $matter): array
    {
        $timing = $matter->timing;
        $recurrence = $timing->recurrence;

        return [
            'id' => $matter->id,
            'title' => $matter->title->asString(),
            'time_kind' => $timing->kind->value,
            'day' => $timing->day?->iso,
            'time' => $timing->time,
            'duration_minutes' => $timing->durationMinutes,
            'recurrence' => $recurrence === null ? null : self::json([
                'frequency' => $recurrence->frequency->value,
                'interval' => $recurrence->interval,
                'weekdays' => array_map(static fn (Weekday $w): string => $w->value, $recurrence->weekdays),
                'until' => $recurrence->until?->iso,
                'count' => $recurrence->count,
            ]),
            'first_year' => $timing->firstYear,
            'count_style' => $timing->countStyle?->value,
            'reminders' => $matter->reminders === null ? null : self::json(array_map(
                static fn (ReminderStep $s): array => ['before' => $s->before, 'at' => $s->at],
                $matter->reminders,
            )),
            'snoozed_until' => $matter->snoozedUntil?->iso,
            'status' => $matter->status->value,
            'outcome' => $matter->outcome,
            'tags' => self::json(array_map(static fn (Tag $t): string => $t->asString(), $matter->tags)),
            'created_at' => self::time($matter->createdAt),
            'touched_at' => self::time($matter->touchedAt),
            'closed_at' => $matter->closedAt === null ? null : self::time($matter->closedAt),
            'deleted_at' => $matter->deletedAt === null ? null : self::time($matter->deletedAt),
        ];
    }

    /**
     * @param array<array-key, mixed> $row
     * @throws RuntimeException a row that is no matter
     */
    public static function matter(array $row): Matter
    {
        $title = Title::from(self::string($row, 'title'));
        $kind = TimeKind::tryFrom(self::string($row, 'time_kind'));
        $status = MatterStatus::tryFrom(self::string($row, 'status'));
        if (!$title instanceof Title || $kind === null || $status === null) {
            throw new RuntimeException('A stored matter is not a matter');
        }
        $recurrence = null;
        $rule = self::decode($row['recurrence'] ?? null);
        if (is_array($rule)) {
            $frequency = Frequency::tryFrom(is_string($rule['frequency'] ?? null) ? $rule['frequency'] : '');
            $weekdays = [];
            foreach (is_array($rule['weekdays'] ?? null) ? $rule['weekdays'] : [] as $name) {
                $weekday = is_string($name) ? Weekday::tryFrom($name) : null;
                if ($weekday !== null) {
                    $weekdays[] = $weekday;
                }
            }
            $recurrence = $frequency === null ? null : Recurrence::from(
                $frequency,
                is_int($rule['interval'] ?? null) ? $rule['interval'] : 1,
                $weekdays,
                is_string($rule['until'] ?? null) ? Day::from($rule['until']) : null,
                is_int($rule['count'] ?? null) ? $rule['count'] : null,
            );
            if (!$recurrence instanceof Recurrence) {
                throw new RuntimeException('A stored recurrence is not one');
            }
        }
        $timing = Timing::from(
            $kind,
            self::day($row, 'day'),
            self::nullableString($row, 'time'),
            is_int($row['duration_minutes'] ?? null) ? $row['duration_minutes'] : null,
            $recurrence,
            is_int($row['first_year'] ?? null) ? $row['first_year'] : null,
            CountStyle::tryFrom(self::nullableString($row, 'count_style') ?? ''),
        );
        if (!$timing instanceof Timing) {
            throw new RuntimeException('A stored time is not one: ' . $timing->message);
        }
        $reminders = null;
        $steps = self::decode($row['reminders'] ?? null);
        if (is_array($steps)) {
            $reminders = [];
            foreach ($steps as $step) {
                $made = is_array($step) && is_string($step['before'] ?? null)
                    ? ReminderStep::from($step['before'], is_string($step['at'] ?? null) ? $step['at'] : null)
                    : null;
                if ($made instanceof ReminderStep) {
                    $reminders[] = $made;
                }
            }
        }

        return new Matter(
            self::string($row, 'id'),
            $title,
            $timing,
            $reminders,
            self::day($row, 'snoozed_until'),
            $status,
            self::nullableString($row, 'outcome'),
            self::tags($row),
            self::moment($row, 'created_at') ?? throw new RuntimeException('A stored matter has no time'),
            self::moment($row, 'touched_at') ?? throw new RuntimeException('A stored matter has no time'),
            self::moment($row, 'closed_at'),
            self::moment($row, 'deleted_at'),
        );
    }

    /**
     * @param array<array-key, mixed> $row
     * @throws RuntimeException a row that is no item
     */
    public static function item(array $row): Item
    {
        $kind = ItemKind::tryFrom(self::string($row, 'kind'));
        if ($kind === null) {
            throw new RuntimeException('A stored item is not an item');
        }
        $fileId = self::nullableString($row, 'file_id');

        return Item::restore(
            self::string($row, 'id'),
            self::string($row, 'matter_id'),
            $kind,
            self::day($row, 'occurrence'),
            self::moment($row, 'created_at') ?? throw new RuntimeException('A stored item has no time'),
            self::nullableString($row, 'text'),
            self::nullableString($row, 'url'),
            self::nullableString($row, 'title'),
            $fileId === null ? null : new FileRef(
                $fileId,
                self::string($row, 'file_path'),
                self::string($row, 'file_name'),
                self::nullableString($row, 'media_type'),
                is_int($row['size'] ?? null) ? $row['size'] : null,
            ),
        );
    }

    /**
     * @param array<array-key, mixed> $row
     * @return list<Tag>
     * @throws RuntimeException tags that are none
     */
    private static function tags(array $row): array
    {
        $tags = [];
        $texts = self::decode($row['tags'] ?? null);
        foreach (is_array($texts) ? $texts : [] as $text) {
            $tag = is_string($text) ? Tag::from($text) : null;
            if (!$tag instanceof Tag) {
                throw new RuntimeException('A stored tag is not a tag');
            }
            $tags[] = $tag;
        }

        return $tags;
    }

    public static function time(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format(self::TIME);
    }

    /**
     * @param array<array-key, mixed>|list<mixed> $value
     * @throws RuntimeException
     */
    private static function json(array $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            throw new RuntimeException('Could not write JSON: ' . $exception->getMessage(), 0, $exception);
        }
    }

    private static function decode(mixed $value): mixed
    {
        if (!is_string($value)) {
            return null;
        }
        try {
            return json_decode($value, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
    }

    /** @param array<array-key, mixed> $row */
    private static function string(array $row, string $column): string
    {
        $value = $row[$column] ?? null;

        return is_string($value) ? $value : throw new RuntimeException("A stored row has no $column");
    }

    /** @param array<array-key, mixed> $row */
    private static function nullableString(array $row, string $column): ?string
    {
        $value = $row[$column] ?? null;

        return is_string($value) ? $value : null;
    }

    /** @param array<array-key, mixed> $row */
    private static function day(array $row, string $column): ?Day
    {
        $value = self::nullableString($row, $column);

        return $value === null ? null : Day::from($value);
    }

    /** @param array<array-key, mixed> $row */
    private static function moment(array $row, string $column): ?DateTimeImmutable
    {
        $value = self::nullableString($row, $column);
        if ($value === null) {
            return null;
        }
        $time = DateTimeImmutable::createFromFormat(self::READ, $value, new DateTimeZone('UTC'));

        return $time === false ? null : $time;
    }
}
