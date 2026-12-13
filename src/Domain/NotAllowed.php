<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/**
 * A change the matter's state does not allow: closing a recurring matter, closing one already
 * closed, a link that would go round in a circle. `code` for clients, `message` in words.
 */
final readonly class NotAllowed implements DomainError
{
    public function __construct(public string $code, public string $message)
    {
    }
}
