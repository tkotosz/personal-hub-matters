<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A notification for the owner, as personal-hub's notifier takes it (`matters.notification.requested`,
 * contract/notifications.md): delivered once per `dedupeKey`.
 */
final readonly class Notification
{
    public function __construct(
        public string $dedupeKey,
        public string $title,
        public ?string $text,
        public string $link,
        public Urgency $urgency,
    ) {
    }

    /** @return array<string, string> the event's `data` */
    public function data(): array
    {
        return array_filter([
            'dedupeKey' => $this->dedupeKey,
            'title' => mb_substr($this->title, 0, 100),
            'text' => $this->text === null ? null : mb_substr($this->text, 0, 300),
            'link' => $this->link,
            'urgency' => $this->urgency->value,
        ], static fn (?string $value): bool => $value !== null);
    }
}
