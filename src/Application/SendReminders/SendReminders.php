<?php

declare(strict_types=1);

namespace App\Application\SendReminders;

use App\Application\SendReminders\Component\SendDue;
use App\Application\SendReminders\Data\ReminderRound;
use App\Application\SendReminders\Data\RemindersSent;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case behind the worker's minute: the reminders due now sent, once each. */
final readonly class SendReminders
{
    /** @return Pipeline<ReminderRound, RemindersSent, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ReminderRound::class, 'Send reminders')
            ->pipe(SendDue::class);
    }
}
