<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** No matter (or item) with the id given, or one that was deleted. */
final readonly class NotFound implements DomainError
{
    public function __construct(public string $id, public string $message = 'No such matter')
    {
    }
}
