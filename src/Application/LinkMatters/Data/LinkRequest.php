<?php

declare(strict_types=1);

namespace App\Application\LinkMatters\Data;

/**
 * The command: link two matters (`BLOCKS`, `BEFORE`, `PART_OF`, `RELATED`, from the first one's side),
 * or unlink them.
 */
final readonly class LinkRequest
{
    public function __construct(public string $fromId, public string $kind, public string $toId)
    {
    }
}
