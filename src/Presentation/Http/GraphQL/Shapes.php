<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\ShowMatter\Data\MatterQuery;
use App\Application\ShowMatter\ShowMatter;
use App\Application\Views\LinkView;
use App\Application\Views\MatterPage;
use App\Application\Views\MatterView;
use App\Application\Views\OccurrenceView;
use App\Domain\InvalidInput;
use App\Domain\Item;
use App\Domain\Matter;
use App\Domain\MatterStatus;
use App\Domain\NotAllowed;
use App\Domain\NotFound;
use App\Domain\ReminderStep;
use App\Domain\Tag;
use App\Domain\Weekday;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PersonalHub\Sdk\GraphQL\Connection;
use RuntimeException;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

/**
 * The domain's values in the GraphQL schema's shapes (`schema/admin.graphql`). A matter reached
 * through another one (a link, what it waits for, an agenda entry) gets its page's fields
 * (items, links, occurrences) only when they are asked for: those are functions the default field
 * resolver calls.
 */
final readonly class Shapes
{
    public function __construct(private Pipelines $pipelines)
    {
    }

    /** @return array<string, mixed> */
    public function view(MatterView $view): array
    {
        $matter = $view->matter;

        return [
            ...$this->basics($matter),
            'status' => $matter->deletedAt !== null
                ? 'DELETED'
                : ($matter->status === MatterStatus::Closed ? 'CLOSED' : ($view->isPast ? 'PAST' : 'OPEN')),
            'nextReminderAt' => $view->nextReminderAt === null ? null : self::time($view->nextReminderAt),
            'nextOccurrence' => $view->nextOccurrence?->iso,
            'items' => array_map(self::item(...), $view->items),
            'itemCount' => count($view->items),
            'occurrences' => array_map($this->occurrence(...), $view->occurrences),
            'links' => array_map(
                fn (LinkView $l): array => ['kind' => $l->kind, 'matter' => $this->matter($l->other)],
                $view->links,
            ),
            'waitsFor' => array_map($this->matter(...), $view->waitsFor),
        ];
    }

    /**
     * A matter reached through another one: its page's fields read when asked for.
     *
     * @return array<string, mixed>
     */
    public function matter(Matter $matter): array
    {
        $view = null;
        $load = function () use ($matter, &$view): array {
            if ($view === null) {
                $found = $this->pipelines->run(ShowMatter::class, new MatterQuery($matter->id));
                if ($found instanceof BrokenPipe) {
                    throw new RuntimeException('The matter could not be read', 0, $found->exception);
                }
                $view = $found instanceof NotFound ? [] : $this->view($found);
            }

            return $view;
        };
        $field = static fn (string $name): Closure => static fn (): mixed => $load()[$name] ?? null;

        return [
            ...$this->basics($matter),
            'status' => $field('status'),
            'nextReminderAt' => $field('nextReminderAt'),
            'nextOccurrence' => $field('nextOccurrence'),
            'items' => static fn (): mixed => $load()['items'] ?? [],
            'itemCount' => static fn (): mixed => $load()['itemCount'] ?? 0,
            'occurrences' => static fn (): mixed => $load()['occurrences'] ?? [],
            'links' => static fn (): mixed => $load()['links'] ?? [],
            'waitsFor' => static fn (): mixed => $load()['waitsFor'] ?? [],
        ];
    }

    /** @return array<string, mixed> */
    public function occurrence(OccurrenceView $occurrence): array
    {
        return [
            'matter' => $this->matter($occurrence->matter),
            'date' => $occurrence->day->iso,
            'years' => $occurrence->years,
            'items' => array_map(self::item(...), $occurrence->items),
        ];
    }

    /** @return array<string, mixed> a MatterConnection; the cursor is the offset of the next page */
    public function page(MatterPage $page, int $offset): array
    {
        return [
            'nodes' => array_map($this->view(...), $page->matters),
            'pageInfo' => [
                'hasNextPage' => $page->hasNextPage,
                'endCursor' => $page->hasNextPage
                    ? Connection::encodeCursor((string) ($offset + count($page->matters)))
                    : null,
            ],
            'totalCount' => $page->totalCount,
        ];
    }

    /** @return array<string, mixed> */
    public static function item(Item $item): array
    {
        return [
            'id' => $item->id,
            'kind' => $item->kind->value,
            'occurrence' => $item->occurrence?->iso,
            'createdAt' => self::time($item->createdAt),
            'text' => $item->text,
            'url' => $item->url,
            'title' => $item->title,
            'fileId' => $item->file?->fileId,
            'path' => $item->file?->path,
            'name' => $item->file?->name,
            'mediaType' => $item->file?->mediaType,
            'size' => $item->file?->size,
        ];
    }

    /** @return list<array{path: list<string>, code: string, message: string}> */
    public static function userErrors(InvalidInput|NotFound|NotAllowed $error): array
    {
        return [match (true) {
            $error instanceof InvalidInput => [
                'path' => $error->path,
                'code' => $error->code,
                'message' => $error->message,
            ],
            $error instanceof NotFound => ['path' => ['id'], 'code' => 'NOT_FOUND', 'message' => $error->message],
            $error instanceof NotAllowed => ['path' => [], 'code' => $error->code, 'message' => $error->message],
        }];
    }

    public static function time(DateTimeImmutable $time): string
    {
        return $time->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
    }

    /** @return array<string, mixed> the fields every matter has without its page */
    private function basics(Matter $matter): array
    {
        $timing = $matter->timing;
        $recurrence = $timing->recurrence;

        return [
            'id' => $matter->id,
            'title' => $matter->title->asString(),
            'time' => [
                'kind' => $timing->kind->value,
                'date' => $timing->day?->iso,
                'time' => $timing->time,
                'durationMinutes' => $timing->durationMinutes,
                'recurrence' => $recurrence === null ? null : [
                    'frequency' => $recurrence->frequency->value,
                    'interval' => $recurrence->interval,
                    'weekdays' => array_map(static fn (Weekday $w): string => $w->value, $recurrence->weekdays),
                    'until' => $recurrence->until?->iso,
                    'count' => $recurrence->count,
                    'text' => $recurrence->text(),
                ],
                'firstYear' => $timing->firstYear,
                'countStyle' => $timing->countStyle?->value,
            ],
            'outcome' => $matter->outcome,
            'tags' => array_map(static fn (Tag $t): string => $t->asString(), $matter->tags),
            'createdAt' => self::time($matter->createdAt),
            'touchedAt' => self::time($matter->touchedAt),
            'closedAt' => $matter->closedAt === null ? null : self::time($matter->closedAt),
            'deletedAt' => $matter->deletedAt === null ? null : self::time($matter->deletedAt),
            'snoozedUntil' => $matter->snoozedUntil?->iso,
            'reminders' => array_map(
                static fn (ReminderStep $s): array => ['before' => $s->before, 'at' => $s->at],
                $matter->reminderSteps(),
            ),
            'remindersAreDefault' => $matter->reminders === null,
        ];
    }
}
