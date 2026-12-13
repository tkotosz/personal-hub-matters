<?php

declare(strict_types=1);

namespace App\Application\SendReminders\Data;

/** The result: how many reminders went out. */
final readonly class RemindersSent
{
    public function __construct(public int $count)
    {
    }
}
