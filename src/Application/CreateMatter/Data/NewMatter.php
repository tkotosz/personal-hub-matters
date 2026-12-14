<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Data;

use App\Application\Shared\TimeInput;

/** The command: a new matter's title, time and tags (an empty list: none). */
final readonly class NewMatter
{
    /** @param list<string> $tags */
    public function __construct(public string $title, public TimeInput $time, public array $tags)
    {
    }
}
