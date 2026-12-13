<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\DueReminder;
use App\Domain\Item;
use App\Domain\Link;
use App\Domain\Matter;
use App\Domain\Matters;
use App\Domain\Notification;
use App\Domain\SearchDocument;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The matters in memory: for the application tests. What a real store announces is listed instead:
 * `announced` (event type and subject), `notifications`, and `searchDocuments` (the latest by
 * matter id; null after a deletion).
 */
final class InMemoryMatters implements Matters
{
    /** @var array<string, Matter> */
    private array $matters = [];

    /** @var array<string, Item> in the order added */
    private array $items = [];

    /** @var list<Link> */
    private array $links = [];

    /** @var array<string, list<string>> by matter id */
    private array $sent = [];

    /** @var list<string> `<type> <subject>` */
    public array $announced = [];

    /** @var list<Notification> */
    public array $notifications = [];

    /** @var array<string, array<string, mixed>|null> */
    public array $searchDocuments = [];

    public function __construct(private readonly DateTimeZone $zone = new DateTimeZone('Europe/Budapest'))
    {
    }

    public function get(string $id): ?Matter
    {
        return $this->matters[$id] ?? null;
    }

    public function save(Matter $matter, string $event): void
    {
        $this->matters[$matter->id] = $matter;
        $this->announce("matters.matter.$event", $matter->id);
        $this->document($matter);
    }

    public function all(): array
    {
        return array_values(array_filter($this->matters, static fn (Matter $m): bool => $m->deletedAt === null));
    }

    public function deleted(): array
    {
        $deleted = array_values(array_filter($this->matters, static fn (Matter $m): bool => $m->deletedAt !== null));
        usort($deleted, static fn (Matter $a, Matter $b): int => $b->deletedAt <=> $a->deletedAt);

        return $deleted;
    }

    public function items(string $matterId): array
    {
        return array_values(array_filter($this->items, static fn (Item $i): bool => $i->matterId === $matterId));
    }

    public function itemsOf(array $matterIds): array
    {
        $byMatter = [];
        foreach ($matterIds as $id) {
            $byMatter[$id] = $this->items($id);
        }

        return $byMatter;
    }

    public function item(string $id): ?Item
    {
        return $this->items[$id] ?? null;
    }

    public function addItem(Item $item, Matter $touched): void
    {
        $this->items[$item->id] = $item;
        $this->save($touched, 'updated');
    }

    public function removeItem(Item $item, Matter $touched, DateTimeImmutable $at): void
    {
        unset($this->items[$item->id]);
        $this->save($touched, 'updated');
    }

    public function links(): array
    {
        return $this->links;
    }

    public function addLink(Link $link): void
    {
        foreach ($this->links as $existing) {
            if ($existing->equals($link)) {
                return;
            }
        }
        $this->links[] = $link;
        $this->announce('matters.matter.updated', $link->from);
        $this->announce('matters.matter.updated', $link->to);
    }

    public function removeLink(Link $link): bool
    {
        $before = count($this->links);
        $this->links = array_values(array_filter($this->links, static fn (Link $l): bool => !$l->equals($link)));

        return count($this->links) < $before;
    }

    public function notify(Notification $notification): void
    {
        $this->notifications[] = $notification;
        $this->announce('matters.notification.requested', $notification->dedupeKey);
    }

    public function sentReminders(string $matterId): array
    {
        return $this->sent[$matterId] ?? [];
    }

    public function remind(DueReminder $reminder): bool
    {
        if (in_array($reminder->key(), $this->sent[$reminder->matterId] ?? [], true)) {
            return false;
        }
        $this->sent[$reminder->matterId][] = $reminder->key();
        $this->notify($reminder->notification);

        return true;
    }

    public function reindex(string $reindexId): int
    {
        $count = 0;
        foreach ($this->all() as $matter) {
            $this->document($matter);
            ++$count;
        }
        $this->announce('matters.searchReindex.completed', $reindexId);

        return $count;
    }

    public function purge(DateTimeImmutable $deletedBefore): int
    {
        $count = 0;
        foreach ($this->matters as $id => $matter) {
            if ($matter->deletedAt !== null && $matter->deletedAt < $deletedBefore) {
                unset($this->matters[$id], $this->sent[$id], $this->searchDocuments[$id]);
                $this->items = array_filter($this->items, static fn (Item $i): bool => $i->matterId !== $id);
                $this->links = array_values(array_filter(
                    $this->links,
                    static fn (Link $l): bool => $l->from !== $id && $l->to !== $id,
                ));
                $this->announce('matters.matter.purged', $id);
                ++$count;
            }
        }

        return $count;
    }

    private function document(Matter $matter): void
    {
        if ($matter->deletedAt !== null) {
            $this->searchDocuments[$matter->id] = null;
            $this->announce('matters.searchDocument.deleted', $matter->id);

            return;
        }
        $this->searchDocuments[$matter->id] = SearchDocument::of(
            $matter,
            $this->items($matter->id),
            $this->zone,
        )->data();
        $this->announce('matters.searchDocument.updated', $matter->id);
    }

    private function announce(string $type, string $subject): void
    {
        $this->announced[] = "$type $subject";
    }
}
