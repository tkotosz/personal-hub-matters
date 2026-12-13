<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use RuntimeException;

/**
 * Where matters, their items and links are kept. Every change is announced in the same
 * transaction: `matters.matter.<event>` (thin, the id) and the matter's search document
 * (`matters.searchDocument.updated`, or `.deleted` for a deleted matter). It can be down, as a
 * database can: that throws.
 */
interface Matters
{
    /**
     * A matter by id, a deleted one too; null when there is none.
     *
     * @throws RuntimeException
     */
    public function get(string $id): ?Matter;

    /**
     * Keeps a new or changed matter and announces it: `matters.matter.$event` (`created`,
     * `updated`, `closed`, `reopened`, `deleted`, `restored`) and its search document.
     *
     * @throws RuntimeException
     */
    public function save(Matter $matter, string $event): void;

    /**
     * Every matter not deleted.
     *
     * @return list<Matter>
     * @throws RuntimeException
     */
    public function all(): array;

    /**
     * The deleted matters, the latest deleted first.
     *
     * @return list<Matter>
     * @throws RuntimeException
     */
    public function deleted(): array;

    /**
     * A matter's items, oldest first (removed ones left out).
     *
     * @return list<Item>
     * @throws RuntimeException
     */
    public function items(string $matterId): array;

    /**
     * The items of several matters, by matter id.
     *
     * @param list<string> $matterIds
     * @return array<string, list<Item>>
     * @throws RuntimeException
     */
    public function itemsOf(array $matterIds): array;

    /**
     * An item by id (not removed), or null.
     *
     * @throws RuntimeException
     */
    public function item(string $id): ?Item;

    /**
     * Keeps a new item, with its matter touched (saved as `updated`, with its search document).
     *
     * @throws RuntimeException
     */
    public function addItem(Item $item, Matter $touched): void;

    /**
     * Takes an item out of its matter's timeline, with its matter touched.
     *
     * @throws RuntimeException
     */
    public function removeItem(Item $item, Matter $touched, DateTimeImmutable $at): void;

    /**
     * Every link between matters.
     *
     * @return list<Link>
     * @throws RuntimeException
     */
    public function links(): array;

    /**
     * Keeps a link (the same link twice is one), announcing both matters as `updated`.
     *
     * @throws RuntimeException
     */
    public function addLink(Link $link): void;

    /**
     * Removes a link; false when there was none.
     *
     * @throws RuntimeException
     */
    public function removeLink(Link $link): bool;

    /**
     * Asks the notifier to notify the owner (`matters.notification.requested`).
     *
     * @throws RuntimeException
     */
    public function notify(Notification $notification): void;

    /**
     * The reminders of a matter sent before (`DueReminder::key()`).
     *
     * @return list<string>
     * @throws RuntimeException
     */
    public function sentReminders(string $matterId): array;

    /**
     * Sends a reminder once: recorded as sent with its notification in one transaction; false when
     * it was sent before.
     *
     * @throws RuntimeException
     */
    public function remind(DueReminder $reminder): bool;

    /**
     * Announces the search document of every matter not deleted again, then
     * `matters.searchReindex.completed` with the reindex id and the count (contract/search.md).
     *
     * @return int how many documents
     * @throws RuntimeException
     */
    public function reindex(string $reindexId): int;

    /**
     * Removes for good the matters deleted before a moment (with their items, links and reminders),
     * announcing each as `matters.matter.purged`.
     *
     * @return int how many
     * @throws RuntimeException
     */
    public function purge(DateTimeImmutable $deletedBefore): int;
}
