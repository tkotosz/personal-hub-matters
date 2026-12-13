<?php

declare(strict_types=1);

namespace App\Application\DeleteMatter\Data;

/** The command: the matter to delete. */
final readonly class Deletion
{
    public function __construct(public string $id)
    {
    }
}
