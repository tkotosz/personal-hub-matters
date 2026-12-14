<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeZone;

/**
 * A matter as personal-hub's search service keeps it (contract/search.md): type `matter`, its
 * title, its tags and the words of its items and its outcome, a link to its page, the date that
 * matters, and its kind, state and tags as keywords.
 */
final readonly class SearchDocument
{
    public const int MAX_TEXT = 20000;

    /** @param list<string> $keywords */
    private function __construct(
        public string $id,
        public string $title,
        public string $text,
        public string $link,
        public ?string $date,
        public array $keywords,
    ) {
    }

    /** @param list<Item> $items */
    public static function of(Matter $matter, array $items, DateTimeZone $zone): self
    {
        $tags = array_map(static fn (Tag $tag): string => $tag->asString(), $matter->tags);
        $words = array_filter([
            implode(', ', $tags),
            $matter->outcome,
            ...array_map(static fn (Item $item): string => $item->words(), $items),
        ], static fn (?string $w): bool => $w !== null && $w !== '');
        $date = $matter->closedAt ?? ($matter->timing->day?->at($matter->timing->time, $zone));

        return new self(
            $matter->id,
            $matter->title->asString(),
            mb_substr(implode("\n", $words), 0, self::MAX_TEXT),
            "/matters/$matter->id",
            $date?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z'),
            [
                strtolower($matter->timing->kind->name),
                strtolower($matter->status->name),
                ...($matter->timing->isRecurring() ? ['recurring'] : []),
                ...$tags,
            ],
        );
    }

    /** All its words in one text, for the service's own search (title first). */
    public function allWords(): string
    {
        return $this->title . "\n" . $this->text;
    }

    /** @return array<string, mixed> the `matters.searchDocument.updated` event's data */
    public function data(): array
    {
        return array_filter([
            'type' => 'matter',
            'id' => $this->id,
            'title' => mb_substr($this->title, 0, 300),
            'text' => $this->text === '' ? null : $this->text,
            'link' => $this->link,
            'date' => $this->date,
            'keywords' => $this->keywords,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
