<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A file kept by personal-hub's files service (contract/files.md), as an item points to it: its id,
 * its path (`matters/<matter id>/<name>`), its name, media type and size. The bytes never pass
 * through this service.
 */
final readonly class FileRef
{
    public function __construct(
        public string $fileId,
        public string $path,
        public string $name,
        public ?string $mediaType,
        public ?int $size,
    ) {
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mediaType ?? '', 'image/');
    }
}
