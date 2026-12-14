<?php

declare(strict_types=1);

namespace App\Application\ListTags\Data;

use App\Application\Views\TagCount;

/** The tags in use, the most used first. */
final readonly class Tags
{
    /** @param list<TagCount> $tags */
    public function __construct(public array $tags)
    {
    }
}
