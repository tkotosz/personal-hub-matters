<?php

declare(strict_types=1);

namespace App\Application\SnoozeMatter\Data;

/** The command: no reminders of a matter before a day (`YYYY-MM-DD`); null: remind again. */
final readonly class Snooze
{
    public function __construct(public string $id, public ?string $until)
    {
    }
}
