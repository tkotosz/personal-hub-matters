<?php

declare(strict_types=1);

namespace App\Application\AddItem\Data;

/**
 * The command: an item for a matter's timeline. A note (`text`), a link (`url`, `title`), or a
 * file the files service keeps (`fileId`, `path`, `name`, `mediaType`, `size`). `occurrence`: the
 * day of a recurring matter's occurrence it belongs to (by default the next one).
 */
final readonly class NewItem
{
    public function __construct(
        public string $matterId,
        public string $kind,
        public ?string $occurrence = null,
        public ?string $text = null,
        public ?string $url = null,
        public ?string $title = null,
        public ?string $fileId = null,
        public ?string $path = null,
        public ?string $name = null,
        public ?string $mediaType = null,
        public ?int $size = null,
    ) {
    }
}
