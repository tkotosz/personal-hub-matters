<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Data;

use App\Domain\Tag;
use App\Domain\Timing;
use App\Domain\Title;

/** A new matter's title, time and tags, checked. */
final readonly class CheckedMatter
{
    /** @param list<Tag> $tags */
    public function __construct(public Title $title, public Timing $timing, public array $tags)
    {
    }
}
