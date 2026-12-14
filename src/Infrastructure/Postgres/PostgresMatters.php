<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\DueReminder;
use App\Domain\Item;
use App\Domain\Link;
use App\Domain\LinkKind;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\Notification;
use App\Domain\SearchDocument;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use Throwable;
use Tkotosz\CloudEventsOutbox\EventRecorder;

use function Safe\preg_match;

/**
 * The matters in the service's PostgreSQL database (`migrations/001-matters.sql`). A change and its
 * events (into the outbox table, through the same connection) are saved in one transaction: the
 * matter's `matters.matter.<event>`, and its search document.
 */
final readonly class PostgresMatters implements Matters
{
    private const string UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function __construct(private PDO $pdo, private EventRecorder $events, private DateTimeZone $zone)
    {
    }

    public function get(string $id): ?Matter
    {
        if (preg_match(self::UUID, $id) !== 1) {
            return null;
        }
        $rows = $this->select('SELECT ' . MatterRows::MATTER_COLUMNS . ' FROM matters WHERE id = ?', [$id]);

        return $rows === [] ? null : MatterRows::matter($rows[0]);
    }

    public function save(Matter $matter, string $event): void
    {
        $this->transaction(function () use ($matter, $event): void {
            $this->write($matter);
            $this->announce($matter, $event);
        });
    }

    public function all(): array
    {
        return array_map(
            MatterRows::matter(...),
            $this->select(
                'SELECT ' . MatterRows::MATTER_COLUMNS . ' FROM matters WHERE deleted_at IS NULL ORDER BY id',
            ),
        );
    }

    public function deleted(): array
    {
        return array_map(
            MatterRows::matter(...),
            $this->select(
                'SELECT ' . MatterRows::MATTER_COLUMNS
                . ' FROM matters WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC',
            ),
        );
    }

    public function items(string $matterId): array
    {
        return $this->itemsOf([$matterId])[$matterId];
    }

    public function itemsOf(array $matterIds): array
    {
        $byMatter = [];
        foreach ($matterIds as $id) {
            $byMatter[$id] = [];
        }
        $ids = array_values(array_filter(
            $matterIds,
            static fn (string $id): bool => preg_match(self::UUID, $id) === 1,
        ));
        if ($ids === []) {
            return $byMatter;
        }
        $marks = implode(', ', array_fill(0, count($ids), 'CAST(? AS uuid)'));
        $rows = $this->select(
            'SELECT ' . MatterRows::ITEM_COLUMNS
            . " FROM items WHERE removed_at IS NULL AND matter_id IN ($marks) ORDER BY created_at, id",
            $ids,
        );
        foreach ($rows as $row) {
            $item = MatterRows::item($row);
            $byMatter[$item->matterId][] = $item;
        }

        return $byMatter;
    }

    public function item(string $id): ?Item
    {
        if (preg_match(self::UUID, $id) !== 1) {
            return null;
        }
        $rows = $this->select(
            'SELECT ' . MatterRows::ITEM_COLUMNS . ' FROM items WHERE id = ? AND removed_at IS NULL',
            [$id],
        );

        return $rows === [] ? null : MatterRows::item($rows[0]);
    }

    public function addItem(Item $item, Matter $touched): void
    {
        $this->transaction(function () use ($item, $touched): void {
            $this->execute(
                'INSERT INTO items (id, matter_id, kind, occurrence, created_at, text, url, title, file_id, file_path, '
                . 'file_name, media_type, size) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $item->id,
                    $item->matterId,
                    $item->kind->value,
                    $item->occurrence?->iso,
                    MatterRows::time($item->createdAt),
                    $item->text,
                    $item->url,
                    $item->title,
                    $item->file?->fileId,
                    $item->file?->path,
                    $item->file?->name,
                    $item->file?->mediaType,
                    $item->file?->size,
                ],
            );
            $this->write($touched);
            $this->announce($touched, 'updated');
        });
    }

    public function removeItem(Item $item, Matter $touched, DateTimeImmutable $at): void
    {
        $this->transaction(function () use ($item, $touched, $at): void {
            $this->execute('UPDATE items SET removed_at = ? WHERE id = ?', [MatterRows::time($at), $item->id]);
            $this->write($touched);
            $this->announce($touched, 'updated');
        });
    }

    public function links(): array
    {
        $links = [];
        foreach ($this->select('SELECT from_id, kind, to_id FROM links ORDER BY created_at') as $row) {
            $kind = LinkKind::tryFrom(is_string($row['kind'] ?? null) ? $row['kind'] : '');
            if ($kind !== null && is_string($row['from_id'] ?? null) && is_string($row['to_id'] ?? null)) {
                $links[] = Link::restore($row['from_id'], $kind, $row['to_id']);
            }
        }

        return $links;
    }

    public function addLink(Link $link): void
    {
        $this->transaction(function () use ($link): void {
            $this->execute(
                'INSERT INTO links (from_id, kind, to_id, created_at) VALUES (?, ?, ?, now()) ON CONFLICT DO NOTHING',
                [$link->from, $link->kind->value, $link->to],
            );
            $this->events->record('matters.matter.updated', $link->from, ['id' => $link->from]);
            $this->events->record('matters.matter.updated', $link->to, ['id' => $link->to]);
        });
    }

    public function removeLink(Link $link): bool
    {
        if (preg_match(self::UUID, $link->from) !== 1 || preg_match(self::UUID, $link->to) !== 1) {
            return false;
        }

        return $this->execute(
            'DELETE FROM links WHERE from_id = ? AND kind = ? AND to_id = ?',
            [$link->from, $link->kind->value, $link->to],
        ) > 0;
    }

    public function notify(Notification $notification): void
    {
        $this->transaction(function () use ($notification): void {
            $this->recordNotification($notification);
        });
    }

    public function sentReminders(string $matterId): array
    {
        if (preg_match(self::UUID, $matterId) !== 1) {
            return [];
        }
        $keys = [];
        foreach (
            $this->select(
                "SELECT to_char(occurrence, 'YYYY-MM-DD') AS day, step FROM sent_reminders WHERE matter_id = ?",
                [$matterId],
            ) as $row
        ) {
            if (is_string($row['day'] ?? null) && is_string($row['step'] ?? null)) {
                $keys[] = "{$row['day']}|{$row['step']}";
            }
        }

        return $keys;
    }

    public function remind(DueReminder $reminder): bool
    {
        $sent = false;
        $this->transaction(function () use ($reminder, &$sent): void {
            $sent = $this->execute(
                'INSERT INTO sent_reminders (matter_id, occurrence, step, sent_at) VALUES (?, ?, ?, now()) '
                . 'ON CONFLICT DO NOTHING',
                [$reminder->matterId, $reminder->day->iso, $reminder->step],
            ) > 0;
            if ($sent) {
                $this->recordNotification($reminder->notification);
            }
        });

        return $sent;
    }

    public function reindex(string $reindexId): int
    {
        $count = 0;
        foreach ($this->all() as $matter) {
            $this->transaction(function () use ($matter): void {
                $this->recordDocument($matter);
            });
            ++$count;
        }
        $this->transaction(function () use ($reindexId, $count): void {
            $this->events->record(
                'matters.searchReindex.completed',
                $reindexId,
                ['reindexId' => $reindexId, 'count' => $count],
            );
        });

        return $count;
    }

    public function purge(DateTimeImmutable $deletedBefore): int
    {
        $rows = $this->select(
            'SELECT id FROM matters WHERE deleted_at IS NOT NULL AND deleted_at < ?',
            [MatterRows::time($deletedBefore)],
        );
        $count = 0;
        foreach ($rows as $row) {
            $id = is_string($row['id'] ?? null) ? $row['id'] : null;
            if ($id === null) {
                continue;
            }
            $this->transaction(function () use ($id): void {
                $this->execute('DELETE FROM matters WHERE id = ?', [$id]);
                $this->events->record('matters.matter.purged', $id, ['id' => $id]);
            });
            ++$count;
        }

        return $count;
    }

    private function write(Matter $matter): void
    {
        $row = MatterRows::matterRow($matter);
        $columns = array_keys($row);
        $updates = implode(', ', array_map(
            static fn (string $c): string => "$c = EXCLUDED.$c",
            array_slice($columns, 1),
        ));
        $this->execute(
            sprintf(
                'INSERT INTO matters (%s) VALUES (%s) ON CONFLICT (id) DO UPDATE SET %s',
                implode(', ', $columns),
                implode(', ', array_map(
                    static fn (string $c): string => in_array($c, ['recurrence', 'reminders', 'tags'], true)
                        ? 'CAST(? AS jsonb)'
                        : '?',
                    $columns,
                )),
                $updates,
            ),
            array_values($row),
        );
    }

    private function announce(Matter $matter, string $event): void
    {
        $this->events->record("matters.matter.$event", $matter->id, ['id' => $matter->id]);
        $this->recordDocument($matter);
    }

    private function recordDocument(Matter $matter): void
    {
        if ($matter->deletedAt !== null) {
            $this->events->record(
                'matters.searchDocument.deleted',
                $matter->id,
                ['type' => 'matter', 'id' => $matter->id],
            );

            return;
        }
        $document = SearchDocument::of($matter, $this->items($matter->id), $this->zone);
        $this->events->record('matters.searchDocument.updated', $matter->id, $document->data());
    }

    private function recordNotification(Notification $notification): void
    {
        $subject = preg_match(
            '/[0-9a-f-]{36}/',
            $notification->link,
            $id,
        ) === 1 && isset($id[0]) ? $id[0] : $notification->dedupeKey;
        $this->events->record('matters.notification.requested', $subject, $notification->data());
    }

    /** @param Closure(): void $work */
    private function transaction(Closure $work): void
    {
        $outer = !$this->pdo->inTransaction();
        try {
            if ($outer) {
                $this->pdo->beginTransaction();
            }
            $work();
            if ($outer) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($outer && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new RuntimeException('The matters could not be saved: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param list<string|int|null> $values
     * @return list<array<array-key, mixed>>
     */
    private function select(string $sql, array $values = []): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($values);
            $rows = [];
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }

            return $rows;
        } catch (Throwable $exception) {
            throw new RuntimeException('The matters could not be read: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /** @param list<string|int|null> $values */
    private function execute(string $sql, array $values): int
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($values);

            return $statement->rowCount();
        } catch (Throwable $exception) {
            throw new RuntimeException('The matters could not be saved: ' . $exception->getMessage(), 0, $exception);
        }
    }
}
