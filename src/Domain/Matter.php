<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * A matter (Hungarian *ügy*): a living folder with a title, a time (or none), a timeline of
 * items, links to other matters and tags to find it by again. It is open until the owner closes it with an optional
 * outcome line; recurring matters never close (they end with an `until`). A one-off event whose
 * time is over is past by itself.
 *
 * `reminders` null means its kind's defaults (`Reminders::defaultsFor()`); an empty list, none.
 */
final readonly class Matter
{
    /**
     * @param list<ReminderStep>|null $reminders
     * @param list<Tag> $tags
     */
    public function __construct(
        public string $id,
        public Title $title,
        public Timing $timing,
        public ?array $reminders,
        public ?Day $snoozedUntil,
        public MatterStatus $status,
        public ?string $outcome,
        public array $tags,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $touchedAt,
        public ?DateTimeImmutable $closedAt = null,
        public ?DateTimeImmutable $deletedAt = null,
    ) {
    }

    public static function open(string $id, Title $title, Timing $timing, DateTimeImmutable $at): self
    {
        return new self($id, $title, $timing, null, null, MatterStatus::Open, null, [], $at, $at);
    }

    public function isOpen(): bool
    {
        return $this->status === MatterStatus::Open && $this->deletedAt === null;
    }

    public function isPast(DateTimeImmutable $now, DateTimeZone $zone): bool
    {
        return $this->status === MatterStatus::Open && $this->timing->isPast($now, $zone);
    }

    /**
     * Its reminder steps: its own, or its kind's defaults.
     *
     * @return list<ReminderStep>
     */
    public function reminderSteps(): array
    {
        return $this->reminders ?? Reminders::defaultsFor($this->timing);
    }

    public function retitled(Title $title, DateTimeImmutable $at): self
    {
        return $this->with(title: $title, touchedAt: $at);
    }

    /** A new time; its reminders already sent stay sent (they are named by day and step). */
    public function retimed(Timing $timing, DateTimeImmutable $at): self
    {
        return $this->with(timing: $timing, touchedAt: $at);
    }

    /** @param list<ReminderStep>|null $reminders null: the kind's defaults */
    public function withReminders(?array $reminders, DateTimeImmutable $at): self
    {
        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $reminders,
            $this->snoozedUntil,
            $this->status,
            $this->outcome,
            $this->tags,
            $this->createdAt,
            $at,
            $this->closedAt,
            $this->deletedAt,
        );
    }

    public function snoozedUntil(?Day $until, DateTimeImmutable $at): self
    {
        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $this->reminders,
            $until,
            $this->status,
            $this->outcome,
            $this->tags,
            $this->createdAt,
            $at,
            $this->closedAt,
            $this->deletedAt,
        );
    }

    /**
     * Its tags replaced (an empty list: none).
     *
     * @param list<Tag> $tags
     */
    public function tagged(array $tags, DateTimeImmutable $at): self
    {
        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $this->reminders,
            $this->snoozedUntil,
            $this->status,
            $this->outcome,
            $tags,
            $this->createdAt,
            $at,
            $this->closedAt,
            $this->deletedAt,
        );
    }

    /** Whether it has the tag (case and accents ignored). */
    public function hasTag(Tag $tag): bool
    {
        foreach ($this->tags as $own) {
            if ($own->key() === $tag->key()) {
                return true;
            }
        }

        return false;
    }

    /** Touched: something was added to its timeline. */
    public function touched(DateTimeImmutable $at): self
    {
        return $this->with(touchedAt: $at);
    }

    /** Closed with an outcome line; a recurring matter never closes, a closed one stays as it was. */
    public function close(?string $outcome, DateTimeImmutable $at): self|NotAllowed
    {
        if ($this->timing->isRecurring()) {
            return new NotAllowed(
                'CANNOT_CLOSE_RECURRING',
                'A recurring matter never closes: give it an end (until) instead.',
            );
        }
        if ($this->status === MatterStatus::Closed) {
            return new NotAllowed('ALREADY_CLOSED', 'The matter is closed already.');
        }

        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $this->reminders,
            $this->snoozedUntil,
            MatterStatus::Closed,
            $outcome,
            $this->tags,
            $this->createdAt,
            $at,
            $at,
            $this->deletedAt,
        );
    }

    /** Open again (closed by mistake): the outcome line goes. */
    public function reopen(DateTimeImmutable $at): self|NotAllowed
    {
        if ($this->status !== MatterStatus::Closed) {
            return new NotAllowed('NOT_CLOSED', 'The matter is open.');
        }

        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $this->reminders,
            $this->snoozedUntil,
            MatterStatus::Open,
            null,
            $this->tags,
            $this->createdAt,
            $at,
            null,
            $this->deletedAt,
        );
    }

    /** Deleted: gone from every list, restorable for 30 days, then purged. */
    public function delete(DateTimeImmutable $at): self|NotAllowed
    {
        return $this->deletedAt !== null
            ? new NotAllowed('ALREADY_DELETED', 'The matter is deleted already.')
            : $this->withDeletedAt($at);
    }

    public function restore(): self|NotAllowed
    {
        return $this->deletedAt === null
            ? new NotAllowed('NOT_DELETED', 'The matter is not deleted.')
            : $this->withDeletedAt(null);
    }

    private function withDeletedAt(?DateTimeImmutable $at): self
    {
        return new self(
            $this->id,
            $this->title,
            $this->timing,
            $this->reminders,
            $this->snoozedUntil,
            $this->status,
            $this->outcome,
            $this->tags,
            $this->createdAt,
            $this->touchedAt,
            $this->closedAt,
            $at,
        );
    }

    private function with(?Title $title = null, ?Timing $timing = null, ?DateTimeImmutable $touchedAt = null): self
    {
        return new self(
            $this->id,
            $title ?? $this->title,
            $timing ?? $this->timing,
            $this->reminders,
            $this->snoozedUntil,
            $this->status,
            $this->outcome,
            $this->tags,
            $this->createdAt,
            $touchedAt ?? $this->touchedAt,
            $this->closedAt,
            $this->deletedAt,
        );
    }
}
