<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

use function Safe\parse_url;

/**
 * One thing in a matter's timeline: a note, a link or a file. It belongs to the matter, or to one
 * occurrence (a day) of a recurring matter.
 */
final readonly class Item
{
    public const int MAX_NOTE = 10000;
    public const int MAX_URL = 2000;
    public const int MAX_LINK_TITLE = 300;

    private function __construct(
        public string $id,
        public string $matterId,
        public ItemKind $kind,
        public ?Day $occurrence,
        public DateTimeImmutable $createdAt,
        public ?string $text = null,
        public ?string $url = null,
        public ?string $title = null,
        public ?FileRef $file = null,
    ) {
    }

    /** A note: its text, 1 to 10 000 characters, not only spaces. */
    public static function note(
        string $id,
        string $matterId,
        ?Day $occurrence,
        DateTimeImmutable $at,
        string $text,
    ): self|InvalidInput {
        $text = trim($text);

        return $text === '' || mb_strlen($text) > self::MAX_NOTE
            ? new InvalidInput('INVALID_ITEM', ['input', 'text'], 'A note is 1 to 10000 characters, not only spaces.')
            : new self($id, $matterId, ItemKind::Note, $occurrence, $at, text: $text);
    }

    /** A link: an http or https address (at most 2000 characters) and a title (at most 300; blank: none). */
    public static function link(
        string $id,
        string $matterId,
        ?Day $occurrence,
        DateTimeImmutable $at,
        string $url,
        ?string $title,
    ): self|InvalidInput {
        $url = trim($url);
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);
        $isWeb = in_array($scheme, ['http', 'https'], true) && is_string($host) && $host !== '';
        if (!$isWeb || mb_strlen($url) > self::MAX_URL) {
            return new InvalidInput(
                'INVALID_ITEM',
                ['input', 'url'],
                'A link is an http or https address, at most 2000 characters.',
            );
        }
        $title = trim($title ?? '');
        if (mb_strlen($title) > self::MAX_LINK_TITLE) {
            return new InvalidInput('INVALID_ITEM', ['input', 'title'], "A link's title is at most 300 characters.");
        }

        return new self(
            $id,
            $matterId,
            ItemKind::Link,
            $occurrence,
            $at,
            url: $url,
            title: $title === '' ? null : $title,
        );
    }

    /** A file the files service keeps in the matter's folder (`matters/<matter id>/…`). */
    public static function file(
        string $id,
        string $matterId,
        ?Day $occurrence,
        DateTimeImmutable $at,
        FileRef $file,
    ): self|InvalidInput {
        if ($file->fileId === '' || !str_starts_with($file->path, "matters/$matterId/") || trim($file->name) === '') {
            return new InvalidInput(
                'INVALID_ITEM',
                ['input', 'path'],
                "A matter's file is kept in its folder: matters/<matter id>/<name>.",
            );
        }

        return new self($id, $matterId, ItemKind::File, $occurrence, $at, file: $file);
    }

    /** The item as kept (a store reading it back). */
    public static function restore(
        string $id,
        string $matterId,
        ItemKind $kind,
        ?Day $occurrence,
        DateTimeImmutable $createdAt,
        ?string $text,
        ?string $url,
        ?string $title,
        ?FileRef $file,
    ): self {
        return new self($id, $matterId, $kind, $occurrence, $createdAt, $text, $url, $title, $file);
    }

    /** The words search finds it by: a note's text, a link's title and address, a file's name. */
    public function words(): string
    {
        return match ($this->kind) {
            ItemKind::Note => (string) $this->text,
            ItemKind::Link => trim(($this->title ?? '') . ' ' . $this->url),
            ItemKind::File => $this->file === null ? '' : $this->file->name,
        };
    }
}
