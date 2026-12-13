<?php

declare(strict_types=1);

namespace App\Application\CreateMatter\Data;

use App\Application\Shared\TimeInput;

/** The command: a new matter's title and time. */
final readonly class NewMatter
{
    public function __construct(public string $title, public TimeInput $time)
    {
    }
}
