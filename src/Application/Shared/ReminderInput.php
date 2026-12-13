<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** A reminder step as given: `before` (ISO 8601 duration), `at` (`HH:MM`) or none. */
final readonly class ReminderInput
{
    public function __construct(public string $before, public ?string $at = null)
    {
    }
}
